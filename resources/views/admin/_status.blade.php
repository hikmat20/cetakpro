@php $tone = match ($order->status) { 'pending_payment' => 'wait', 'delivered' => 'ok', 'cancelled', 'expired' => 'bad', default => 'info' }; @endphp
<span class="st {{ $tone }}">{{ $order->statusLabel() }}</span>
