@if ($paginator->hasPages())
<nav class="pagination" aria-label="Постраничная навигация">
    <ul>
        <li>
            @if ($paginator->onFirstPage())
                <span class="disabled" aria-disabled="true">Назад</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Назад</a>
            @endif
        </li>
        @foreach ($elements as $element)
            @if (is_string($element))
                <li><span class="disabled">{{ $element }}</span></li>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    <li>
                        @if ($page == $paginator->currentPage())
                            <span class="current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="Страница {{ $page }}">{{ $page }}</a>
                        @endif
                    </li>
                @endforeach
            @endif
        @endforeach
        <li>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">Вперёд</a>
            @else
                <span class="disabled" aria-disabled="true">Вперёд</span>
            @endif
        </li>
    </ul>
</nav>
@endif