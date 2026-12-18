<!doctype html>
<html lang="id">
<body style="font-family:Arial,sans-serif;color:#0B1B4D;line-height:1.6">
<h2>Halo, {{ $order->user->name }}</h2>
<p>Status pesanan <b>#{{ $order->number }}</b> sekarang: <b>{{ $order->statusLabel() }}</b>.</p>
@if ($order->status === 'shipped' && $order->tracking_number)
<p>Dikirim dengan {{ $order->courier_label }}, nomor resi <b>{{ $order->tracking_number }}</b>.</p>
@endif
<p><a href="{{ route('orders.show', $order) }}" style="display:inline-block;background:#1E4FD8;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none">Lihat pesanan</a></p>
</body>
</html>
