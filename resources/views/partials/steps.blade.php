{{-- $step: 1 Keranjang, 2 Checkout, 3 Pembayaran, 4 Pesanan diproses --}}
<div class="co-h"><div class="wrap co-hd">
<ol class="steps">
@foreach (['Keranjang', 'Checkout', 'Pembayaran', 'Pesanan diproses'] as $i => $label)
<li class="@if ($i + 1 < $step) done @elseif ($i + 1 === $step) cur @endif"><i>{{ $i + 1 < $step ? '✓' : $i + 1 }}</i>{{ $label }}</li>
@endforeach
</ol>
<span style="display:flex;align-items:center;gap:6.5px;font-size:11.5px;font-weight:500;color:var(--text)"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1E4FD8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>Pembayaran aman</span>
</div></div>
