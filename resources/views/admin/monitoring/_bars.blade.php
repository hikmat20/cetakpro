@php
    $rows = collect($rows);
    $max = max(1, $rows->max('value'));
@endphp
@forelse ($rows as $r)
<div style="padding:5px 0"><div class="row2 sp-b" style="font-size:12.5px;flex-wrap:nowrap"><span style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;@if ($mono ?? false) font-family:ui-monospace,Consolas,monospace;font-size:12px @endif" title="{{ $r['label'] }}">{{ $r['label'] }}</span><b style="color:var(--ink)">{{ \App\Support\Format::number($r['value']) }}</b></div>
<div class="meter" aria-hidden="true"><i class="{{ $r['level'] ?? '' }}" style="width:{{ max(2, round($r['value'] / $max * 100)) }}%"></i></div></div>
@empty
<p class="note">{{ $empty ?? 'Belum ada data.' }}</p>
@endforelse
