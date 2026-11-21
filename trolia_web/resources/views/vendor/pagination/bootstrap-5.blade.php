@if ($paginator->hasPages())
    <nav class="pagination-wrapper" aria-label="Navigasi Halaman">
        <div class="pagination-info">
            Menampilkan <span class="fw-bold">{{ $paginator->firstItem() }}</span> - <span class="fw-bold">{{ $paginator->lastItem() }}</span> dari <span class="fw-bold">{{ $paginator->total() }}</span> data
        </div>

        <ul class="pagination">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true" aria-label="Sebelumnya">
                    <span class="page-link" aria-hidden="true"><i class="bi bi-chevron-left" style="font-size: 12px;"></i></span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya" title="Halaman Sebelumnya">
                        <i class="bi bi-chevron-left" style="font-size: 12px;"></i>
                    </a>
                </li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <li class="page-item disabled" aria-disabled="true">
                        <span class="page-link" style="border:none !important;background:transparent !important;box-shadow:none !important;color:#94A3B8 !important;">{{ $element }}</span>
                    </li>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="page-item active" aria-current="page">
                                <span class="page-link">{{ $page }}</span>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya" title="Halaman Berikutnya">
                        <i class="bi bi-chevron-right" style="font-size: 12px;"></i>
                    </a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true" aria-label="Berikutnya">
                    <span class="page-link" aria-hidden="true"><i class="bi bi-chevron-right" style="font-size: 12px;"></i></span>
                </li>
            @endif
        </ul>
    </nav>
@endif
