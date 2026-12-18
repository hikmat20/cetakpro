<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class QuoteController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $q = trim((string) $request->query('q'));

        $quotes = QuoteRequest::query()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('number', 'like', "%$q%")->orWhere('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('whatsapp', 'like', "%$q%")))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.quotes.index', [
            'quotes' => $quotes, 'status' => $status, 'q' => $q,
            'counts' => QuoteRequest::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(QuoteRequest $quote)
    {
        return view('admin.quotes.show', ['quote' => $quote->load('product')]);
    }

    public function update(Request $request, QuoteRequest $quote)
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(QuoteRequest::STATUSES))],
            'quoted_price' => ['nullable', 'integer', 'min:0'],
            'admin_note' => ['nullable', 'string', 'max:3000'],
        ]);
        $quote->update($data);

        return back()->with('toast', 'Penawaran tersimpan.');
    }

    public function download(QuoteRequest $quote)
    {
        abort_unless($quote->file_path && Storage::disk('local')->exists($quote->file_path), 404);

        return Storage::disk('local')->download($quote->file_path, $quote->file_name);
    }
}
