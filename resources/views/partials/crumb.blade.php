<nav class="crumb" aria-label="Jejak halaman">
@foreach ($items as [$label, $url])
@if (! $loop->first)<span aria-hidden="true">/</span>@endif
@if ($url)<a href="{{ $url }}">{{ $label }}</a>@else<b>{{ $label }}</b>@endif
@endforeach
</nav>
