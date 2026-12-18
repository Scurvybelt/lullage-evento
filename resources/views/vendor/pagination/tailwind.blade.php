@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación" class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <p class="text-muted">Mostrando {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }}</p>
        <ul class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <li><span aria-disabled="true" class="btn-ghost btn-sm !text-stone-500">Anterior</span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-ghost btn-sm">Anterior</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="px-2 text-muted">{{ $element }}</li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="btn-primary btn-sm">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="btn-ghost btn-sm" aria-label="Ir a la página {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-ghost btn-sm">Siguiente</a></li>
            @else
                <li><span aria-disabled="true" class="btn-ghost btn-sm !text-stone-500">Siguiente</span></li>
            @endif
        </ul>
    </nav>
@endif
