@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="mt-8 flex flex-col items-center justify-between gap-4 border-t border-border pt-6 sm:flex-row">
        <p class="text-sm text-ink-muted tabular-nums">
            @if ($paginator->firstItem())
                Menampilkan
                <span class="font-semibold text-ink">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-ink">{{ $paginator->lastItem() }}</span>
                dari
                <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
                hasil
            @else
                Halaman <span class="font-semibold text-ink">{{ $paginator->currentPage() }}</span>
            @endif
        </p>

        <div class="flex flex-wrap items-center justify-center gap-1.5">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Halaman sebelumnya" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-1 rounded-lg border border-border bg-surface-muted/60 px-3 text-sm font-semibold text-ink-muted/60 cursor-not-allowed">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 01-.02 1.06L8.832 10l3.938 3.71a.75.75 0 11-1.04 1.08l-4.5-4.25a.75.75 0 010-1.08l4.5-4.25a.75.75 0 011.06.02z" clip-rule="evenodd" />
                    </svg>
                    <span class="hidden sm:inline">Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-1 rounded-lg border border-border-strong bg-surface px-3 text-sm font-semibold text-ink transition-colors hover:border-charcoal hover:bg-surface-muted">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 01-.02 1.06L8.832 10l3.938 3.71a.75.75 0 11-1.04 1.08l-4.5-4.25a.75.75 0 010-1.08l4.5-4.25a.75.75 0 011.06.02z" clip-rule="evenodd" />
                    </svg>
                    <span class="hidden sm:inline">Sebelumnya</span>
                </a>
            @endif

            {{-- Pagination Elements (always visible on mobile & desktop so Page 1, 2, ... never vanish) --}}
            @if (isset($elements) && is_array($elements))
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true" class="inline-flex min-h-[44px] min-w-[36px] items-center justify-center px-2 text-sm font-semibold text-ink-muted">
                            {{ $element }}
                        </span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg border border-accent bg-accent px-3 text-sm font-bold text-white shadow-xs tabular-nums">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg border border-border-strong bg-surface px-3 text-sm font-semibold text-ink transition-colors hover:border-charcoal hover:bg-surface-muted tabular-nums">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endif

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-1 rounded-lg border border-border-strong bg-surface px-3 text-sm font-semibold text-ink transition-colors hover:border-charcoal hover:bg-surface-muted">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
                    </svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="Halaman berikutnya" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-1 rounded-lg border border-border bg-surface-muted/60 px-3 text-sm font-semibold text-ink-muted/60 cursor-not-allowed">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
