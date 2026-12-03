@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <p>Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }}</p>
        <div class="flex flex-wrap gap-2">
            @if ($paginator->onFirstPage())<span class="btn btn-secondary" aria-disabled="true">Sebelumnya</span>@else<a data-navigation class="btn btn-secondary" rel="prev" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>@endif
            @foreach ($elements as $element)
                @if (is_string($element))<span class="px-2 py-3">{{ $element }}</span>@else
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())<span aria-current="page" class="btn btn-primary">{{ $page }}</span>@else<a data-navigation class="btn btn-secondary" aria-label="Halaman {{ $page }}" href="{{ $url }}">{{ $page }}</a>@endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())<a data-navigation class="btn btn-secondary" rel="next" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>@else<span class="btn btn-secondary" aria-disabled="true">Berikutnya</span>@endif
        </div>
    </nav>
@else
    <p class="mt-5">Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }}</p>
@endif
