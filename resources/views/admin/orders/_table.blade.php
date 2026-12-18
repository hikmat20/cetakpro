@if ($orders->isEmpty())
<p class="note" style="padding:14px">Tidak ada pesanan.</p>
@else
<table class="tbl"><thead><tr><th>No. pesanan</th><th>Pelanggan</th><th>Produk</th><th>Total</th><th>Status</th><th>Waktu</th></tr></thead><tbody>
@foreach ($orders as $o)
<tr class="row" data-href="{{ route('admin.orders.show', $o) }}" tabindex="0">
<td class="mono"><a href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a></td>
<td><b style="color:var(--ink)">{{ $o->recipient_name }}</b><br><small class="note">{{ $o->city }}</small></td>
<td>{{ $o->items->first()?->name }}@if ($o->items->count() > 1) <span class="note">+{{ $o->items->count() - 1 }}</span>@endif</td>
<td>@rupiah($o->total)</td><td>@include('admin._status', ['order' => $o])</td>
<td class="note">{{ $o->created_at->translatedFormat('j M H.i') }}</td></tr>
@endforeach
</tbody></table>
@endif
