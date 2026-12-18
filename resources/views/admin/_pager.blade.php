@if ($p->hasPages())
<nav class="pager" aria-label="Halaman">
@if ($p->onFirstPage())<span>‹</span>@else<a href="{{ $p->previousPageUrl() }}" rel="prev">‹</a>@endif
@foreach ($p->getUrlRange(max(1, $p->currentPage() - 2), min($p->lastPage(), $p->currentPage() + 2)) as $n => $url)
@if ($n === $p->currentPage())<span class="on" aria-current="page">{{ $n }}</span>@else<a href="{{ $url }}">{{ $n }}</a>@endif
@endforeach
@if ($p->hasMorePages())<a href="{{ $p->nextPageUrl() }}" rel="next">›</a>@else<span>›</span>@endif
</nav>
@endif
