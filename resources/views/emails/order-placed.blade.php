<!doctype html>
<html lang="id">
<body style="font-family:Arial,sans-serif;color:#0B1B4D;line-height:1.6">
<h2>Terima kasih, {{ $order->user->name }}</h2>
<p>Pesanan <b>#{{ $order->number }}</b> sudah kami terima dan menunggu pembayaran sebesar <b>@rupiah($order->total)</b>.</p>
<p>Bayar sebelum {{ $order->expires_at->timezone(config('app.timezone'))->translatedFormat('j F Y, H.i') }}, lalu pantau produksi dan pengiriman lewat akun Anda.</p>
<p><a href="{{ route('payments.show', $order) }}" style="display:inline-block;background:#1E4FD8;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none">Lihat cara pembayaran</a></p>
<p style="color:#4A5578;font-size:12px">Akun Anda dibuat otomatis dari data checkout. Masuk dengan email ini dan kata sandi yang Anda buat.</p>
</body>
</html>
