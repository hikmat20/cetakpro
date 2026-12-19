{{-- Checklist SEO langsung. $page: hasil Seo::audited() atau null (produk baru). Field: meta_title, meta_description, focus_keyword, slug, description. --}}
@php $checks = $page['checks'] ?? []; @endphp
<section class="card seo-panel" id="seo-panel" data-title-min="{{ \App\Support\Seo::TITLE[0] }}" data-title-max="{{ \App\Support\Seo::TITLE[1] }}" data-desc-min="{{ \App\Support\Seo::DESC[0] }}" data-desc-max="{{ \App\Support\Seo::DESC[1] }}" data-mode="{{ $mode }}" data-suffix="{{ $suffix ?? '' }}" data-fallback-title="{{ $fallbackTitle ?? '' }}" data-fallback-desc="{{ $fallbackDesc ?? '' }}" data-slug="{{ $slug ?? '' }}" data-content-min="{{ $contentMin ?? 0 }}" data-base-url="{{ $baseUrl }}">
<h2>SEO <span class="seo-score {{ $page['grade'] ?? 'bad' }}" id="seo-score">{{ $page['score'] ?? 0 }}</span></h2>
<div class="serp" aria-label="Pratinjau di hasil pencarian Google">
<small class="serp-url" id="serp-url">{{ $page['url'] ?? $baseUrl }}</small>
<b class="serp-title" id="serp-title">{{ $page['title'] ?? '' }}</b>
<p class="serp-desc" id="serp-desc">{{ $page['description'] ?? '' }}</p>
</div>
<ul class="seo-list" id="seo-list">
@foreach ($checks as $c)
<li class="{{ $c['status'] }}" data-key="{{ $c['key'] }}"><i aria-hidden="true"></i><div><b>{{ $c['label'] }}</b>@if ($c['hint'])<small>{{ $c['hint'] }}</small>@endif</div><span class="sr">{{ ['ok' => 'Lolos', 'warn' => 'Perlu dicek', 'bad' => 'Belum'][$c['status']] }}</span></li>
@endforeach
</ul>
<p class="note">Poin berubah saat Anda mengetik. Keunikan judul dan gambar dicek ulang saat disimpan.</p>
</section>
@once
@push('scripts')<script src="{{ \App\Support\Asset::url('js/admin-seo.js') }}" defer></script>@endpush
@endonce
