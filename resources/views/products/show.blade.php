@extends('layouts.app')

@php $seo = \App\Support\Seo::page('product', $product); @endphp
@section('title', $seo['title'])
@section('description', $seo['description'])
@section('canonical', $seo['url'])
@section('og_type', 'product')
@section('og_image', $product->imageUrl())

@push('head')
@php $ld = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product->name,
    'image' => [$product->imageUrl()],
    'description' => $seo['description'],
    'sku' => $product->slug,
    'brand' => ['@type' => 'Brand', 'name' => config('shop.name')],
    'category' => $category->name,
    'offers' => [
        '@type' => 'Offer',
        'url' => $seo['url'],
        'priceCurrency' => 'IDR',
        'price' => $product->priceFor(0, 0, 0),
        'availability' => 'https://schema.org/InStock',
    ],
]; @endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
@php
    $guarantees = [
        ['<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>', 'Cek file gratis', 'Tim kami periksa desain sebelum naik cetak.'],
        ['<path d="M20 12a8 8 0 1 1-2.3-5.7"/><path d="M20 4v4h-4"/>', 'Cetak ulang', 'Gratis jika salah produksi.'],
        ['<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>', 'Produksi '.($category->options['production_days'] ?? ''), 'Dihitung setelah desain disetujui.'],
        ['<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.5"/><circle cx="17" cy="18" r="1.5"/>', 'Kirim ke seluruh Indonesia', 'Pilih kurir saat checkout.'],
    ];
    $shareUrl = urlencode(route('products.show', $product));
    $shareText = urlencode($product->name.' - CetakPro');
    $firstPrice = $product->priceFor(0, 0, 0);
    $firstQty = $category->quantities()[0] ?? ['amount' => 1];
    $galleryViews = [['z' => 1, 'o' => '50% 50%', 'l' => 'Tampilan penuh'], ['z' => 1.8, 'o' => '62% 62%', 'l' => 'Detail depan'], ['z' => 1.8, 'o' => '30% 36%', 'l' => 'Detail belakang'], ['z' => 2.4, 'o' => '78% 24%', 'l' => 'Detail aksen']];
    $productData = [
        'base' => $product->price,
        'materialSurcharge' => \App\Models\Product::MATERIAL_SURCHARGE,
        'finishSurcharge' => \App\Models\Product::FINISH_SURCHARGE,
        'materials' => $category->materials(),
        'finishes' => $category->finishes(),
        'quantities' => $category->quantities(),
        'views' => $galleryViews,
    ];
@endphp
<div class="wrap" style="padding-top:19px">
@include('partials.crumb', ['items' => [['Beranda', route('home')], ['Semua Produk', route('products.index')], [$category->name, route('products.index', ['kategori' => $category->slug])], [$product->name, null]]])
</div>

<div class="wrap d-in">
<div class="gal">
<div class="gal-m"><img id="gimg" src="{{ $product->imageUrl() }}" alt="{{ $product->image_alt ?: $product->name }}"></div>
<div class="thumbs" id="thumbs">
@foreach ($galleryViews as $i => $view)
<button type="button" class="@if ($i === 0) on @endif" data-v="{{ $i }}" aria-label="{{ $view['l'] }}"><img src="{{ $product->imageUrl() }}" alt="" style="transform:scale({{ $view['z'] }});transform-origin:{{ $view['o'] }}"></button>
@endforeach
</div>
<div class="gar">
@foreach ($guarantees as [$icon, $title, $text])
<div><i><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg></i><p><b>{{ $title }}</b><span>{{ $text }}</span></p></div>
@endforeach
</div>
</div>

<form class="info" method="post" action="{{ route('cart.store') }}" enctype="multipart/form-data" id="buyform">
@csrf
<input type="hidden" name="product" value="{{ $product->slug }}">
<input type="hidden" name="material" id="f-material" value="0">
<input type="hidden" name="finish" id="f-finish" value="0">
<input type="hidden" name="quantity" id="f-quantity" value="0">
<div style="display:flex;flex-direction:column;gap:9.5px">
<div class="tr">@if ($product->tag)<span class="badge-r">{{ $product->tag }}</span>@endif
<div class="shr2" role="group" aria-label="Bagikan produk">
<a class="ib" target="_blank" rel="noopener" aria-label="Bagikan ke WhatsApp" title="WhatsApp" href="https://wa.me/?text={{ urlencode($product->name.' - CetakPro '.route('products.show', $product)) }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21l1.6-4.7A8.5 8.5 0 1 1 8 19.5z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-.8.8a3.5 3.5 0 0 1-1.5-1.5l.8-.8-1-2z"/></svg></a>
<a class="ib" target="_blank" rel="noopener" aria-label="Bagikan ke Facebook" title="Facebook" href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/></svg></a>
<a class="ib" target="_blank" rel="noopener" aria-label="Bagikan ke Telegram" title="Telegram" href="https://t.me/share/url?url={{ $shareUrl }}&text={{ $shareText }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 4 3 11l6 2.5L11 20l3-4 5 4z"/><path d="m9 13.5 12-9.5"/></svg></a>
<button type="button" class="ib" id="sh-cp" data-url="{{ route('products.show', $product) }}" aria-label="Salin tautan" title="Salin tautan"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3A4 4 0 0 0 11 18.7l1-1"/></svg></button>
</div></div>
<h1>{{ $product->name }}</h1>
<p style="font-size:13.5px;line-height:1.6;color:var(--text)">{{ $category->options['description'] ?? '' }}</p>
</div>

<div class="pricebox"><b id="ptotal">@rupiah($firstPrice)</b><span id="punit">≈ @rupiah($firstPrice / max(1, $firstQty['amount'])) per unit · belum termasuk ongkir</span></div>

<div><span class="lbl">Bahan</span><div class="pills" data-g="material">@foreach ($category->materials() as $i => $label)<button type="button" class="pill @if ($i === 0) on @endif" data-i="{{ $i }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}">{{ $label }}</button>@endforeach</div></div>
<div><span class="lbl">Finishing</span><div class="pills" data-g="finish">@foreach ($category->finishes() as $i => $label)<button type="button" class="pill @if ($i === 0) on @endif" data-i="{{ $i }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}">{{ $label }}</button>@endforeach</div></div>
<div><span class="lbl">Jumlah</span><div class="pills" data-g="quantity">@foreach ($category->quantities() as $i => $q)<button type="button" class="pill @if ($i === 0) on @endif" data-i="{{ $i }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}">{{ $q['label'] }}</button>@endforeach</div></div>

<div><span class="lbl">Upload desain</span>
<label class="drop" id="drop"><i>@include('partials.icon', ['name' => 'up', 'size' => 24])</i><span><b id="fname" style="font-size:12.5px">Tarik file ke sini atau pilih file</b><small id="fhint">PDF, AI, PSD, atau JPG · maks. 50 MB · belum punya desain? Minta bantuan tim desain saat konfirmasi.</small></span>
<input type="file" id="file" name="design" accept=".pdf,.ai,.psd,.jpg,.jpeg,.png" aria-label="Pilih file desain"></label>
@error('design')<div class="err">{{ $message }}</div>@enderror
</div>
<div class="f"><label for="note" class="lbl">Catatan untuk tim cetak <span style="font-weight:400;color:var(--muted)">(opsional)</span></label><textarea class="txt" id="note" name="note" rows="3" maxlength="1000" placeholder="Contoh: warna biru harus sama dengan logo.">{{ old('note') }}</textarea></div>

<div style="display:flex;flex-direction:column;gap:11px"><div class="row">
<button type="submit" name="action" value="add" class="btn btn-line" style="flex:1 1 200px">@include('partials.icon', ['name' => 'cart', 'size' => 20])Tambah ke Keranjang</button>
<button type="submit" name="action" value="buy" class="btn btn-blue" style="flex:1 1 200px">Beli Sekarang</button>
</div>
<button type="button" class="btn btn-soft" data-open-modal="rfq-modal">Minta Penawaran untuk Jumlah Besar / Custom</button>
</div>
</form>
</div>

<section class="sec tint" style="padding:45px 0"><div class="wrap two">
<div><h2 style="font-size:21.5px;font-weight:700">Deskripsi produk</h2>@if ($product->description)@foreach (preg_split('/\R{2,}/', trim($product->description)) as $para)<p>{{ $para }}</p>@endforeach @else<p>{{ $category->options['description'] ?? '' }}</p>@endif<p>{{ $category->options['note'] ?? '' }}</p></div>
<div><h2 style="font-size:21.5px;font-weight:700">Spesifikasi</h2><div class="tbl">
<div><span>Ukuran</span><span>{{ $product->size }}</span></div>
<div><span>Bahan</span><span id="sp-mat">{{ $category->materials()[0] ?? '' }}</span></div>
<div><span>Finishing</span><span id="sp-fin">{{ $category->finishes()[0] ?? '' }}</span></div>
<div><span>Warna</span><span>Full color CMYK</span></div>
<div><span>Produksi</span><span>{{ $category->options['production_days'] ?? '' }} setelah desain disetujui</span></div>
</div></div>
</div></section>

<section class="sec"><div class="wrap">
<div class="sec-h"><div><h2>Rekomendasi untuk Anda</h2><p>Produk lain yang sering dipesan bersama.</p></div><a class="more" href="{{ route('products.index') }}">Lihat semua →</a></div>
<div class="grid g2" id="rgrid">@include('partials.product-cards', ['products' => $recommendations])</div>
<div class="sent" id="rsent" role="status" aria-live="polite" data-infinite="#rgrid" data-next="{{ $recommendations->nextPageUrl() }}" data-done="Semua rekomendasi sudah ditampilkan"></div>
</div></section>

@php $quoteErrors = old('form') === 'quote' && $errors->any(); @endphp
<div class="mdl" id="rfq-modal" @unless ($quoteErrors) hidden @endunless>
@include('quotes._form', ['product' => $product, 'modal' => true])
</div>

<script type="application/json" id="product-data">@json($productData)</script>
@endsection
