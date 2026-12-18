{{-- Tahap pesanan untuk pelanggan. --}}
@php
    $stages = ['pending_payment' => 'Pembayaran', 'paid' => 'Dibayar', 'design_check' => 'Cek desain', 'production' => 'Produksi', 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'delivered' => 'Selesai'];
    $keys = array_keys($stages);
    $at = array_search($order->status, $keys, true);
@endphp
@if ($at !== false)
<ol class="ostages" aria-label="Tahap pesanan">
@foreach ($stages as $key => $label)
@php $i = $loop->index; @endphp
<li class="@if ($i < $at || $order->status === 'delivered') done @elseif ($i === $at) cur @endif" @if ($i === $at) aria-current="step" @endif><i aria-hidden="true">{{ $i < $at || $order->status === 'delivered' ? '✓' : $i + 1 }}</i><span>{{ $label }}</span></li>
@endforeach
</ol>
@endif
