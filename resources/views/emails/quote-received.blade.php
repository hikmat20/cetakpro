<!doctype html>
<html lang="id">
<body style="font-family:Arial,sans-serif;color:#0B1B4D;line-height:1.6">
<h2>Permintaan penawaran {{ $quote->number }}</h2>
<p><b>{{ $quote->name }}</b> · WhatsApp {{ $quote->whatsapp }} · {{ $quote->email }}</p>
@if ($quote->product_name)<p>Produk: {{ $quote->product_name }}@if ($quote->spec) ({{ $quote->spec }})@endif</p>@endif
<p style="white-space:pre-line">{{ $quote->needs }}</p>
@if ($quote->file_name)<p>Lampiran: {{ $quote->file_name }}</p>@endif
<p><a href="{{ route('admin.quotes.show', $quote) }}" style="display:inline-block;background:#1E4FD8;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none">Buka di panel admin</a></p>
</body>
</html>
