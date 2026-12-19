@extends('admin.layout')

@section('title', 'Monitoring')
@section('actions')
<form method="post" action="{{ route('admin.monitoring.refresh', ['tab' => $tab, 'rentang' => $days]) }}">@csrf<button class="btn sm" type="submit">Muat ulang data</button></form>
@endsection

@section('content')
@use('App\Support\Format')
@php
    $tone = fn ($level) => ['ok' => 'ok', 'warn' => 'wait', 'bad' => 'bad'][$level] ?? 'info';
    $word = fn ($level) => ['ok' => 'Baik', 'warn' => 'Perhatian', 'bad' => 'Masalah'][$level] ?? 'Info';
    $h = $health;
    $failed = collect($checks)->firstWhere('key', 'failed');
@endphp

{{-- Ringkasan kondisi: selalu terlihat di kedua tab --}}
<div class="grid g4">
<div class="card kpi"><small>Kondisi server</small><b><span class="st {{ $tone($h['level']) }}" style="font-size:13px;padding:3px 12px">{{ $h['level'] === 'ok' ? 'Semua baik' : $h['problems'].' perlu dicek' }}</span></b><a class="note" href="{{ route('admin.monitoring.index', ['tab' => 'internal']) }}#server">Lihat rincian</a></div>
<div class="card kpi"><small>Disk</small>
@if ($h['disk'])<b>{{ $h['disk']['pct'] }}% <span class="note" style="font-size:12px;font-weight:400">terpakai</span></b><div class="meter" aria-hidden="true"><i class="{{ $h['disk']['level'] }}" style="width:{{ $h['disk']['pct'] }}%"></i></div><span class="note">{{ $h['disk']['value'] }}</span>
@else<b>-</b><span class="note">Tidak terbaca</span>@endif
</div>
<div class="card kpi"><small>Antrean</small><b>{{ $h['queue']['pending'] ?? ($h['queue']['value'] ?? '-') }}</b><span class="note">{{ implode(' · ', array_filter([isset($h['queue']['pending']) ? 'tugas menunggu' : 'tanpa worker', $failed ? $failed['value'].' gagal' : null])) }}</span></div>
<div class="card kpi"><small>Error terakhir</small><b><span class="st {{ $tone($h['error']['level']) }}" style="font-size:13px;padding:3px 12px">{{ $h['error']['value'] }}</span></b><span class="note" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block" title="{{ $h['error']['note'] }}">{{ $h['error']['note'] ?: 'Log bersih' }}</span></div>
</div>

<nav class="mtabs" aria-label="Sumber data">
<a class="@if ($tab === 'cloudflare') on @endif" href="{{ route('admin.monitoring.index', ['tab' => 'cloudflare']) }}" @if ($tab === 'cloudflare') aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.5 19H8a5 5 0 1 1 .9-9.9A6 6 0 0 1 20 11.5a3.8 3.8 0 0 1-2.5 7.5z"/></svg><span>Cloudflare</span></a>
<a class="@if ($tab === 'internal') on @endif" href="{{ route('admin.monitoring.index', ['tab' => 'internal']) }}" @if ($tab === 'internal') aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v6H4zM4 13h16v6H4zM8 8h.01M8 16h.01"/></svg><span><span class="mt-long">Catatan sendiri &amp; server</span><span class="mt-short">Catatan &amp; server</span></span></a>
</nav>

<nav class="tabs" aria-label="Rentang waktu">
@foreach ($ranges as $d => $label)
<a class="tab @if ($d === $days) on @endif" href="{{ route('admin.monitoring.index', ['tab' => $tab, 'rentang' => $d]) }}">{{ $label }}</a>
@endforeach
</nav>

@if ($tab === 'cloudflare')
{{-- ============================ TAB CLOUDFLARE ============================ --}}
@if (! $cfConfigured)
<section class="card">
<h2>Hubungkan Cloudflare</h2>
<p>Tab ini menampilkan data lalu lintas yang dilihat Cloudflare untuk <b>{{ $hostname ?: 'domain toko' }}</b>: jumlah request, kunjungan, bandwidth, cache, negara, dan status tunnel. Untuk mengaktifkannya:</p>
<ol style="margin:10px 0 0 18px;display:grid;gap:6px;font-size:13px">
<li>Di Cloudflare buka <b>My Profile → API Tokens → Create Token → Custom token</b>.</li>
<li>Beri izin <b>Zone · Analytics · Read</b> untuk zone domain toko. Tambahkan <b>Account · Cloudflare Tunnel · Read</b> bila ingin melihat status tunnel.</li>
<li>Salin <b>Zone ID</b> dan <b>Account ID</b> dari halaman Overview domain (kolom kanan bawah). Tunnel ID ada di halaman tunnel.</li>
<li>Isi di <code>.env</code> server, lalu jalankan <code>docker compose up -d --force-recreate app</code>:
<pre style="margin-top:6px;white-space:pre-wrap;font-size:12px;background:var(--bg);padding:10px;border-radius:8px;border:1px solid var(--line)">CLOUDFLARE_API_TOKEN=...
CLOUDFLARE_ZONE_ID=...
CLOUDFLARE_ACCOUNT_ID=...
CLOUDFLARE_TUNNEL_ID=...</pre></li>
</ol>
<p class="note mt">Token hanya bisa membaca data, tidak bisa mengubah pengaturan. Simpan hanya di <code>.env</code>, jangan di repo.</p>
</section>
@elseif (! $cf['ok'])
<div class="flash bad" role="alert">Data Cloudflare belum bisa diambil. {{ $cf['error'] }}</div>
@else
@php
    $t = $cf['totals'];
    $series = collect($cf['series']);
    $max = max(1, $series->max('requests'));
    $every = max(1, (int) ceil($series->count() / 7));
@endphp
<div class="grid g4">
<div class="card kpi"><small>Request</small><b>{{ Format::number($t['requests']) }}</b><span class="note">{{ $ranges[$days] }} terakhir</span></div>
<div class="card kpi"><small>Kunjungan</small><b>{{ Format::number($t['visits']) }}</b><span class="note">Sesi dari luar situs</span></div>
<div class="card kpi"><small>Bandwidth</small><b>{{ Format::bytes($t['bytes']) }}</b><span class="note">{{ Format::number($t['cached_pct'], 1) }}% dilayani dari cache</span></div>
<div class="card kpi"><small>Error</small><b>{{ Format::number($t['errors_5xx']) }} <span class="note" style="font-size:12px;font-weight:400">5xx</span></b><span class="note">{{ Format::number($t['errors_4xx']) }} respons 4xx</span></div>
</div>

<div class="grid g2 mt">
<section class="card"><h2>Request {{ $days === 1 ? 'per jam' : 'per hari' }}</h2>
@if ($series->isEmpty())
<p class="note">Belum ada lalu lintas di rentang ini.</p>
@else
<div class="chart" role="img" aria-label="Grafik request {{ $days === 1 ? 'per jam' : 'per hari' }}" style="gap:3px;white-space:nowrap">
@foreach ($series as $i => $r)<div title="{{ $r['label'] }}: {{ Format::number($r['requests']) }} request, {{ Format::number($r['visits']) }} kunjungan"><span style="height:{{ max(1, round($r['requests'] / $max * 100)) }}%"></span><small class="lbl">@if ($i % $every === 0){{ $r['label'] }}@else&nbsp;@endif</small></div>@endforeach
</div>
@endif
<p class="note mt">Hanya untuk <b>{{ $hostname }}</b>. Angka Cloudflare berupa estimasi dari sampel, jadi bisa sedikit berbeda dengan catatan sendiri.</p>
</section>

<section class="card"><h2>Status tunnel</h2>
@if (! $tunnel['ok'])
<p class="note">{{ $tunnel['error'] === 'not_configured' ? 'Isi CLOUDFLARE_ACCOUNT_ID dan CLOUDFLARE_TUNNEL_ID, serta izin Cloudflare Tunnel · Read, untuk melihat status tunnel di sini.' : $tunnel['error'] }}</p>
@else
@php $ts = ['healthy' => ['ok', 'Sehat'], 'degraded' => ['wait', 'Terganggu'], 'down' => ['bad', 'Mati'], 'inactive' => ['bad', 'Tidak aktif']][$tunnel['status']] ?? ['info', $tunnel['status']]; @endphp
<div class="row2 sp-b"><span>{{ $tunnel['name'] }}</span><span class="st {{ $ts[0] }}">{{ $ts[1] }}</span></div>
<p class="note mt">{{ count($tunnel['connections']) }} koneksi ke Cloudflare</p>
@foreach ($tunnel['connections'] as $c)
<div class="row2 sp-b" style="padding:6px 0;border-bottom:1px solid var(--line);font-size:12.5px"><span>{{ strtoupper($c['colo']) }} @if ($c['pending'])<span class="st wait">menyambung ulang</span>@endif</span><span class="note">{{ $c['opened_at'] ? \Carbon\CarbonImmutable::parse($c['opened_at'])->diffForHumans() : '-' }} · v{{ $c['version'] }}</span></div>
@endforeach
@endif
</section>
</div>

<div class="grid g2e mt">
<section class="card"><h2>Halaman paling banyak diminta</h2>
@include('admin.monitoring._bars', ['rows' => collect($cf['paths'])->map(fn ($r) => ['label' => $r['path'], 'value' => $r['requests']]), 'mono' => true])
</section>
<section class="card"><h2>Negara</h2>
@include('admin.monitoring._bars', ['rows' => collect($cf['countries'])->map(fn ($r) => ['label' => $r['country'], 'value' => $r['requests']])])
</section>
<section class="card"><h2>Status respons</h2>
@include('admin.monitoring._bars', ['rows' => collect($cf['statuses'])->map(fn ($r) => ['label' => (string) $r['status'], 'value' => $r['requests'], 'level' => $r['status'] >= 500 ? 'bad' : ($r['status'] >= 400 ? 'warn' : null)])])
</section>
<section class="card"><h2>Cache</h2>
@include('admin.monitoring._bars', ['rows' => collect($cf['cache'])->map(fn ($r) => ['label' => $r['status'], 'value' => $r['requests']])])
<p class="note mt">"hit" berarti dilayani Cloudflare tanpa menyentuh server rumah.</p>
</section>
</div>
<p class="note mt">Diambil {{ \Carbon\CarbonImmutable::parse($cf['fetched_at'])->diffForHumans() }}. Data disimpan sementara 10 menit.</p>
@endif

@else
{{-- ============================ TAB CATATAN SENDIRI ============================ --}}
@php
    $s = $stats;
    $t = $s['totals'];
    $maxDay = max(1, $s['daily']->max('views'));
    $every = max(1, (int) ceil($s['daily']->count() / 7));
    $deviceNames = ['mobile' => 'Ponsel', 'tablet' => 'Tablet', 'desktop' => 'Komputer'];
@endphp
@if (! $tracking)
<div class="flash bad" role="alert">Pencatatan kunjungan sedang dimatikan (TRAFFIC_TRACKING=false). Data di bawah adalah catatan lama.</div>
@endif

<div class="grid g4">
<div class="card kpi"><small>Tampilan halaman</small><b>{{ Format::number($t['views']) }}</b><span class="note">{{ Format::number($s['today']['views']) }} hari ini · {{ Format::number($s['today']['last_hour']) }} sejam terakhir</span></div>
<div class="card kpi"><small>Pengunjung</small><b>{{ Format::number($t['visitors']) }}</b><span class="note">{{ $s['today']['active'] }} aktif 5 menit terakhir</span></div>
<div class="card kpi"><small>Konversi</small><b>{{ Format::number($t['conversion'], 2) }}%</b><span class="note">{{ Format::number($t['orders']) }} pesanan dibuat</span></div>
<div class="card kpi"><small>Waktu proses rata-rata</small><b>{{ Format::number($t['avg_ms']) }} ms</b><span class="note">{{ Format::number($t['not_found']) }} halaman 404 · {{ Format::number($t['server_errors']) }} error 5xx</span></div>
</div>

<div class="grid g2 mt">
<section class="card"><h2>Tampilan halaman per hari</h2>
<div class="chart" role="img" aria-label="Grafik tampilan halaman per hari" style="gap:3px;white-space:nowrap">
@foreach ($s['daily'] as $i => $d)<div title="{{ $d['date']->translatedFormat('j M') }}: {{ Format::number($d['views']) }} tampilan, {{ Format::number($d['visitors']) }} pengunjung"><span style="height:{{ max(1, round($d['views'] / $maxDay * 100)) }}%"></span><small class="lbl">@if ($i % $every === 0){{ $d['date']->translatedFormat($s['days'] <= 7 ? 'D' : 'j/n') }}@else&nbsp;@endif</small></div>@endforeach
</div>
<p class="note mt">Pengunjung dihitung unik per hari. Kunjungan admin, bot, dan proses checkout tidak dicatat.</p>
</section>
<section class="card"><h2>Perangkat</h2>
@include('admin.monitoring._bars', ['rows' => $s['devices']->map(fn ($r) => ['label' => $deviceNames[$r->device] ?? $r->device, 'value' => $r->visitors])])
<h2 class="mt">Negara</h2>
@include('admin.monitoring._bars', ['rows' => $s['countries']->map(fn ($r) => ['label' => $r->country, 'value' => $r->visitors]), 'empty' => 'Negara terbaca bila situs dibuka lewat Cloudflare.'])
</section>
</div>

<div class="grid g2e mt">
<section class="card"><h2>Halaman terpopuler</h2>
@if ($s['pages']->isEmpty())<p class="note">Belum ada kunjungan tercatat.</p>@else
<div style="overflow-x:auto"><table class="tbl"><thead><tr><th>Halaman</th><th style="text-align:right">Tampilan</th><th style="text-align:right">Pengunjung</th></tr></thead><tbody>
@foreach ($s['pages'] as $p)<tr><td style="word-break:break-all"><a href="{{ url($p->path) }}" target="_blank" rel="noopener">{{ $p->path }}</a></td><td style="text-align:right">{{ Format::number($p->views) }}</td><td style="text-align:right">{{ Format::number($p->visitors) }}</td></tr>@endforeach
</tbody></table></div>@endif
</section>
<section class="card"><h2>Sumber pengunjung</h2>
@include('admin.monitoring._bars', ['rows' => $s['referrers']->map(fn ($r) => ['label' => $r->referrer ?: 'Langsung / bookmark', 'value' => $r->visitors])])
@if ($s['campaigns']->isNotEmpty())
<h2 class="mt">Kampanye (utm_source)</h2>
@include('admin.monitoring._bars', ['rows' => $s['campaigns']->map(fn ($r) => ['label' => $r->utm_source, 'value' => $r->visitors])])
@endif
</section>
<section class="card"><h2>Halaman paling lambat</h2>
@if ($s['slow']->isEmpty())<p class="note">Belum cukup data (minimal 3 tampilan per halaman).</p>@else
<div style="overflow-x:auto"><table class="tbl"><thead><tr><th>Halaman</th><th style="text-align:right">Rata-rata</th><th style="text-align:right">Terlama</th></tr></thead><tbody>
@foreach ($s['slow'] as $p)<tr><td style="word-break:break-all">{{ $p->path }}</td><td style="text-align:right">{{ Format::number($p->avg_ms) }} ms</td><td style="text-align:right">{{ Format::number($p->max_ms) }} ms</td></tr>@endforeach
</tbody></table></div>@endif
<p class="note mt">Waktu proses di server, belum termasuk waktu kirim ke pengunjung.</p>
</section>
<section class="card"><h2>Halaman tidak ditemukan (404)</h2>
@if ($s['missing']->isEmpty())<p class="note">Tidak ada. Bagus untuk SEO.</p>@else
<div style="overflow-x:auto"><table class="tbl"><thead><tr><th>Alamat</th><th style="text-align:right">Kali</th><th style="text-align:right">Terakhir</th></tr></thead><tbody>
@foreach ($s['missing'] as $p)<tr><td style="word-break:break-all">{{ $p->path }}</td><td style="text-align:right">{{ $p->hits }}</td><td style="text-align:right;white-space:nowrap">{{ \Carbon\CarbonImmutable::parse($p->last_at)->diffForHumans() }}</td></tr>@endforeach
</tbody></table></div>
<p class="note mt">Alamat yang sering dibuka tapi tidak ada bisa diarahkan ulang atau dibuatkan halamannya.</p>@endif
</section>
</div>

<section class="card mt" id="server"><h2>Kondisi server &amp; aplikasi</h2>
<div style="overflow-x:auto"><table class="tbl"><thead><tr><th>Komponen</th><th>Nilai</th><th>Status</th></tr></thead><tbody>
@foreach ($checks as $c)
<tr><td style="white-space:nowrap"><b style="color:var(--ink)">{{ $c['label'] }}</b></td>
<td>{{ $c['value'] }}@if (isset($c['pct']))<div class="meter" aria-hidden="true" style="max-width:220px"><i class="{{ $c['level'] }}" style="width:{{ $c['pct'] }}%"></i></div>@endif @if ($c['note'])<div class="note" style="word-break:break-word">{{ $c['note'] }}</div>@endif</td>
<td><span class="st {{ $tone($c['level']) }}">{{ $word($c['level']) }}</span></td></tr>
@endforeach
</tbody></table></div>
<p class="note mt">Di Docker, memori, beban CPU, dan lama menyala adalah angka mesin server. Catatan kunjungan disimpan {{ $retention }} hari tanpa IP atau user agent.</p>
</section>
@endif
@endsection
