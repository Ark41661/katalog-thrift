@php
    $catMap = ['mix-match' => 'Mix & Match', 'tips-perawatan' => 'Tips Perawatan', 'tren' => 'Tren Fashion', 'panduan' => 'Panduan'];
    $relatedProds = $article->relatedProducts();
@endphp
<x-layouts.public
    :title="$article->title"
    :description="$article->excerpt ?? Str::limit(strip_tags($article->content), 150)"
    active-nav="editorial"
    :store-name="$storeName"
    :og-image="$article->cover_image_url"
>
    <article class="container-editorial max-w-3xl py-10">
        <a href="{{ route('articles.index', ['category' => $article->category]) }}" class="inline-flex rounded-full bg-accent-tint px-3 py-1 text-xs font-bold tracking-wider text-accent uppercase">
            {{ $catMap[$article->category] ?? $article->category }}
        </a>

        <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-ink sm:text-5xl">
            {{ $article->title }}
        </h1>

        <div class="mt-4 flex flex-wrap items-center gap-3 border-b border-border pb-5 text-sm text-ink-muted">
            <span class="font-semibold text-ink">{{ $article->author }}</span>
            <span>·</span>
            <span>{{ $article->read_time }} menit baca</span>
            @if($article->published_at)
                <span>·</span>
                <span>{{ $article->published_at->format('d F Y') }}</span>
            @endif
        </div>

        @if($article->cover_image_url)
            <div class="my-8 overflow-hidden rounded-2xl border border-border bg-surface-muted">
                <img src="{{ $article->cover_image_url }}" alt="{{ $article->title }}" fetchpriority="high" decoding="async" class="w-full object-cover">
            </div>
        @endif

        <div class="space-y-4 text-base leading-relaxed text-ink whitespace-pre-line break-words">
            {!! $article->content !!}
        </div>

        @if($relatedProds->isNotEmpty())
            <section class="mt-10 border-t border-border pt-8">
                <h2 class="mb-4 text-lg font-extrabold text-ink">Produk yang Dibahas</h2>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach($relatedProds as $p)
                        <x-product-card :product="$p" :compact="true" />
                    @endforeach
                </div>
            </section>
        @endif

        <div class="card-surface mt-8 flex flex-wrap items-center justify-between gap-3 p-4">
            <p class="text-sm font-bold text-ink">Bagikan artikel ini:</p>
            <div class="flex flex-wrap gap-2">
                <a href="https://wa.me/?text={{ urlencode($article->title . ' — ' . request()->url()) }}" target="_blank" rel="noopener noreferrer" class="btn-sage">WhatsApp</a>
                <button type="button" id="copy-article-url" class="btn-secondary">Salin Link</button>
            </div>
        </div>

        @if($related->isNotEmpty())
            <section class="mt-10 border-t border-border pt-8">
                <h2 class="mb-4 text-lg font-extrabold text-ink">Artikel Terkait</h2>
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach($related as $r)
                        <a href="{{ route('articles.show', $r->slug) }}" class="group card-surface overflow-hidden transition-shadow hover:shadow-md">
                            <div class="aspect-video bg-surface-muted">
                                @if($r->cover_image_url)
                                    <img src="{{ $r->cover_image_url }}" alt="{{ $r->title }}" loading="lazy" class="h-full w-full object-cover">
                                @endif
                            </div>
                            <div class="p-3.5">
                                <p class="line-clamp-2 text-sm font-bold text-ink group-hover:text-accent">{{ $r->title }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </article>

    @push('scripts')
    <script>
        document.getElementById('copy-article-url')?.addEventListener('click', async function () {
            try {
                await navigator.clipboard.writeText(window.location.href);
                this.textContent = 'Tersalin ✓';
                setTimeout(() => { this.textContent = 'Salin Link'; }, 2000);
            } catch {}
        });
    </script>
    @endpush
</x-layouts.public>
