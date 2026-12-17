@foreach ($products as $product)
<article class="pc fadein" style="--d:{{ min($loop->index, 10) * 50 }}ms">
<a class="pc-img" href="{{ route('products.show', $product) }}"><img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">@if ($product->tag)<span class="tag">{{ $product->tag }}</span>@endif</a>
<div class="pc-b"><a class="pc-n" href="{{ route('products.show', $product) }}">{{ $product->name }}</a><span class="pc-s">{{ $product->spec }}</span>
<div class="pc-f"><b class="price">@rupiah($product->price)</b><a class="btn btn-dark btn-sm" href="{{ route('products.show', $product) }}">Lihat Detail</a></div></div>
</article>
@endforeach
