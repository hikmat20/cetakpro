<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $q = trim((string) $request->query('q'));

        $orders = Order::with(['items', 'user'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('number', 'like', "%$q%")
                ->orWhere('recipient_name', 'like', "%$q%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%"))))
            ->latest()->paginate(20)->withQueryString();

        $counts = Order::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.orders.index', compact('orders', 'counts', 'status', 'q'));
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('items', 'logs', 'payment', 'user')]);
    }

    public function advance(Request $request, Order $order, OrderService $orders)
    {
        $request->validate(['tracking_number' => ['nullable', 'string', 'max:60']]);
        $orders->advance($order, $request->input('tracking_number'));

        return back()->with('toast', 'Status diubah: '.$order->fresh()->statusLabel().'. Email ke pelanggan dikirim.');
    }

    public function design(Request $request, Order $order, OrderItem $item, OrderService $orders)
    {
        abort_unless($item->order_id === $order->id, 404);
        $data = $request->validate([
            'decision' => ['required', 'in:approved,revision'],
            'note' => ['nullable', 'required_if:decision,revision', 'string', 'max:255'],
        ], ['note.required_if' => 'Tulis catatan revisi untuk pelanggan.']);

        $orders->reviewDesign($item, $data['decision'], $data['note'] ?? null);

        return back()->with('toast', $data['decision'] === 'approved' ? 'Desain disetujui.' : 'Permintaan revisi dicatat.');
    }

    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        $orders->cancel($order, $request->input('reason'));

        return back()->with('toast', 'Pesanan dibatalkan.');
    }

    public function refund(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate(['refund_note' => ['required', 'string', 'max:255']], ['refund_note.required' => 'Tulis catatan refund, misalnya bank dan tanggal transfer.']);
        $orders->markRefunded($order, $data['refund_note']);

        return back()->with('toast', 'Refund dicatat.');
    }

    public function check(Order $order, OrderService $orders)
    {
        $status = $orders->syncWithGateway($order);

        return back()->with('toast', match ($status) {
            'paid' => 'Pembayaran ditemukan. Pesanan ditandai dibayar.',
            'expired' => 'Tagihan sudah kedaluwarsa di gateway.',
            'pending' => 'Gateway: masih menunggu pembayaran.',
            default => 'Status tidak bisa dicek untuk gateway ini.',
        });
    }

    public function download(Order $order, OrderItem $item)
    {
        abort_unless($item->order_id === $order->id && $item->design_file_path, 404);
        abort_unless(Storage::disk('local')->exists($item->design_file_path), 404);

        return Storage::disk('local')->download($item->design_file_path, $item->design_file_name);
    }

    public function export(Request $request)
    {
        $status = $request->query('status', 'all');
        $rows = Order::with('user')->when($status !== 'all', fn ($q) => $q->where('status', $status))->latest()->cursor();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nomor', 'Tanggal', 'Pelanggan', 'Email', 'Kota', 'Kurir', 'Resi', 'Subtotal', 'Diskon', 'Ongkir', 'Total', 'Status']);
            foreach ($rows as $o) {
                fputcsv($out, [$o->number, $o->created_at->format('Y-m-d H:i'), $o->user->name, $o->user->email, $o->city, $o->courier_label,
                    $o->tracking_number, $o->subtotal, $o->discount, $o->shipping_cost, $o->total, $o->statusLabel()]);
            }
            fclose($out);
        }, 'pesanan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }
}
