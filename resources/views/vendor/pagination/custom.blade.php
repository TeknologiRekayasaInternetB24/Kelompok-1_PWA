@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-wrap items-center justify-center gap-1.5 sm:gap-2">
        {{-- Previous Page Link --}}
        @if ($paginator->onFirstPage())
            <span class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center px-3 rounded-xl border border-gray-200 dark:border-gray-800 text-gray-400 dark:text-gray-600 bg-gray-50 dark:bg-gray-900/40 text-xs font-bold cursor-not-allowed select-none">
                &lsaquo;
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center px-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface)] text-[var(--text)] hover:bg-[var(--surface-muted)] text-xs font-bold transition-all shadow-sm">
                &lsaquo;
            </a>
        @endif

        {{-- Pagination Elements (Nomor Halaman 1, 2, 3...) --}}
        @foreach ($elements as $element)
            {{-- "Three Dots" Separator --}}
            @if (is_string($element))
                <span class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center px-3 rounded-xl text-xs font-bold text-gray-400 select-none">{{ $element }}</span>
            @endif

            {{-- Array Of Links --}}
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center px-3.5 sm:px-4 rounded-xl btn-primary text-xs font-black shadow-md">
                            {{ $page }}
                        </span>
                    @else
                        <a href="{{ $url }}" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center px-3.5 sm:px-4 rounded-xl border-2 border-[var(--border)] bg-[var(--surface)] text-[var(--text)] hover:border-[var(--primary)] text-xs font-bold transition-all shadow-sm">
                            {{ $page }}
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next Page Link --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center px-3 rounded-xl border-2 border-[var(--border)] bg-[var(--surface)] text-[var(--text)] hover:bg-[var(--surface-muted)] text-xs font-bold transition-all shadow-sm">
                &rsaquo;
            </a>
        @else
            <span class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center px-3 rounded-xl border border-gray-200 dark:border-gray-800 text-gray-400 dark:text-gray-600 bg-gray-50 dark:bg-gray-900/40 text-xs font-bold cursor-not-allowed select-none">
                &rsaquo;
            </span>
        @endif
    </nav>
@endif
