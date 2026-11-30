@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="Paginering">
        <p class="pagination-info">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} van {{ $paginator->total() }}
        </p>

        <div class="pagination-links">
            {{-- Vorige --}}
            @if ($paginator->onFirstPage())
                <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">← Vorige</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-outline btn-sm">← Vorige</a>
            @endif

            {{-- Paginanummers --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pagination-dots">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="btn btn-dark btn-sm" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="btn btn-outline btn-sm" aria-label="Ga naar pagina {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Volgende --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-outline btn-sm">Volgende →</a>
            @else
                <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Volgende →</span>
            @endif
        </div>
    </nav>
@endif
