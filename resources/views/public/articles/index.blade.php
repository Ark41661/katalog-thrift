<x-layouts.public
    title="Editorial Fashion"
    description="Tips mix & match, panduan perawatan pakaian preloved, dan tren fashion berkelanjutan."
    active-nav="editorial"
    :store-name="$storeName"
>
    <section class="bg-charcoal py-12 text-[#FAFAF9]">
        <div class="container-editorial">
            <p class="text-xs font-bold tracking-[0.22em] text-[#D6D3D1] uppercase">Jurnal & Panduan</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-5xl">
                Fashion <span class="text-accent">Editorial</span>
            </h1>
            <p class="mt-3 max-w-xl text-sm leading-relaxed text-[#E7E5E4] sm:text-base">
                Tips mix & match, panduan merawat pakaian thrift, dan cerita gaya berkelanjutan dari tim {{ $storeName }}.
            </p>
        </div>
    </section>

    <div class="container-editorial py-10">
        <nav aria-label="Kategori artikel" class="no-scrollbar mb-8 flex gap-2 overflow-x-auto border-b border-border pb-3">
            <a href="{{ route('articles.index') }}" class="inline-flex min-h-[40px] shrink-0 items-center rounded-full px-4 text-sm font-semibold transition-colors {{ !$activeCategory ? 'bg-charcoal text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}">
                Semua
            </a>
            @foreach($categories as $key => $label)
                <a href="{{ route('articles.index', ['category' => $key]) }}" class="inline-flex min-h-[40px] shrink-0 items-center rounded-full px-4 text-sm font-semibold transition-colors {{ $activeCategory === $key ? 'bg-accent text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        @if($articles->isEmpty())
            <x-empty-state icon="📖" title="Belum ada artikel" description="Konten editorial dan panduan gaya segera hadir." />
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($articles as $a)
                    <a href="{{ route('articles.show', $a->slug) }}" class="group card-surface flex flex-col overflow-hidden transition-shadow hover:shadow-md">
                        <div class="aspect-video w-full overflow-hidden bg-surface-muted">
                            @if($a->cover_image_url)
                                <img src="{{ $a->cover_image_url }}" alt="{{ $a->title }}" loading="lazy" decoding="async" width="640" height="360" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                            @else
                                <div class="flex h-full w-full items-center justify-center bg-charcoal text-3xl text-white" aria-hidden="true">📖</div>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-[11px] font-bold tracking-widest text-accent uppercase">{{ $categories[$a->category] ?? $a->category }}</p>
                            <h2 class="mt-2 line-clamp-2 text-lg font-bold leading-snug text-ink group-hover:text-accent">{{ $a->title }}</h2>
                            @if($a->excerpt)
                                <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-ink-muted">{{ Str::limit($a->excerpt, 110) }}</p>
                            @endif
                            <div class="mt-auto flex flex-wrap items-center gap-3 pt-4 text-xs text-ink-muted">
                                <span>{{ $a->author }}</span>
                                <span>·</span>
                                <span>{{ $a->read_time }} menit baca</span>
                                @if($a->published_at)
                                    <span>·</span>
                                    <span>{{ $a->published_at->format('d M Y') }}</span>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            {{ $articles->links() }}
        @endif
    </div>
</x-layouts.public>
