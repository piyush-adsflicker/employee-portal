@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
    @endphp

    <div
        class="px-4 py-2.5 border-t border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
        <p class="text-slate-500 font-medium">
            Showing <span class="font-bold text-slate-700">{{ $paginator->firstItem() }}</span>
            to <span class="font-bold text-slate-700">{{ $paginator->lastItem() }}</span>
            of <span class="font-bold text-slate-700">{{ $paginator->total() }}</span> records
        </p>

        <nav aria-label="Pagination" class="flex items-center gap-1 flex-wrap justify-center">
            {{-- Previous Button --}}
            @if ($paginator->onFirstPage())
                <span
                    class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed font-semibold">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}"
                    class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-teal-50 hover:text-teal-700 hover:border-teal-200 transition-colors font-semibold">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                </a>
            @endif

            {{-- First Page + Leading Ellipsis --}}
            @if ($start > 1)
                <a href="{{ $paginator->url(1) }}"
                    class="min-w-7 text-center px-2 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-teal-50 hover:text-teal-700 hover:border-teal-200 transition-colors font-bold">
                    1
                </a>
                @if ($start > 2)
                    <span class="px-1.5 py-1 text-slate-400 font-bold select-none">...</span>
                @endif
            @endif

            {{-- Dynamic Sliding Window (current - 2 to current + 2) --}}
            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $current)
                    <span
                        class="min-w-7 text-center px-2 py-1 rounded-lg border border-teal-600 bg-teal-600 text-white font-bold shadow-sm">
                        {{ $page }}
                    </span>
                @else
                    <a href="{{ $paginator->url($page) }}"
                        class="min-w-7 text-center px-2 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-teal-50 hover:text-teal-700 hover:border-teal-200 transition-colors font-bold">
                        {{ $page }}
                    </a>
                @endif
            @endfor

            {{-- Trailing Ellipsis + Last Page --}}
            @if ($end < $last)
                @if ($end < $last - 1)
                    <span class="px-1.5 py-1 text-slate-400 font-bold select-none">...</span>
                @endif
                <a href="{{ $paginator->url($last) }}"
                    class="min-w-7 text-center px-2 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-teal-50 hover:text-teal-700 hover:border-teal-200 transition-colors font-bold">
                    {{ $last }}
                </a>
            @endif

            {{-- Next Button --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}"
                    class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-teal-50 hover:text-teal-700 hover:border-teal-200 transition-colors font-semibold">
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </a>
            @else
                <span
                    class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed font-semibold">
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </span>
            @endif
        </nav>
    </div>
@endif
