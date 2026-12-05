<x-layouts.public
    title="Toko Mitra"
    description="Direktori toko thrift & preloved fashion terkurasi di platform kami."
    active-nav="mitra"
    :store-name="$storeName"
>
    <section class="bg-charcoal py-12 text-[#FAFAF9]">
        <div class="container-editorial flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-end">
            <div>
                <p class="text-xs font-bold tracking-[0.22em] text-[#D6D3D1] uppercase">Direktori Penjual</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-5xl">
                    Toko <span class="text-accent">Mitra</span>
                </h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-[#E7E5E4] sm:text-base">
                    Temukan koleksi thrift dan preloved terpercaya dari berbagai toko mitra terkurasi kami.
                </p>
            </div>
            <a href="{{ route('partner.register') }}" class="btn-primary shrink-0 px-6">+ Daftarkan Toko Kamu</a>
        </div>
    </section>

    <div class="container-editorial py-10">
        <p class="mb-6 text-xs font-extrabold tracking-[0.2em] text-ink-muted uppercase tabular-nums">
            {{ $partners->count() }} Toko Mitra Aktif
        </p>

        @if($partners->isEmpty())
            <x-empty-state icon="🏪" title="Belum ada toko mitra" description="Jadilah toko thrift pertama yang bergabung bersama kami!">
                <a href="{{ route('partner.register') }}" class="btn-primary">Daftar Jadi Mitra →</a>
            </x-empty-state>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($partners as $p)
                    <a href="{{ route('partners.show', $p->store_slug) }}" class="group card-surface flex flex-col overflow-hidden transition-shadow hover:shadow-md">
                        <div class="flex items-center gap-4 bg-charcoal p-5 text-white">
                            <img src="{{ $p->logo_url }}" alt="{{ $p->store_name }}" loading="lazy" width="56" height="56" class="h-14 w-14 shrink-0 rounded-full border-2 border-charcoal-soft bg-surface object-cover">
                            <div class="min-w-0">
                                <h2 class="truncate text-base font-extrabold text-white group-hover:text-accent-tint">{{ $p->store_name }}</h2>
                                @if($p->location)
                                    <p class="mt-0.5 truncate text-xs text-[#D6D3D1]">📍 {{ $p->location }}</p>
                                @endif
                                @if($p->is_verified)
                                    <span class="mt-1.5 inline-flex rounded-full bg-cobalt px-2.5 py-0.5 text-[10px] font-bold text-white">✓ Verified</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col p-5">
                            @if($p->description)
                                <p class="line-clamp-2 text-sm leading-relaxed text-ink-muted">{{ $p->description }}</p>
                            @endif
                            <dl class="mt-auto grid grid-cols-2 gap-4 border-t border-border pt-4">
                                <div>
                                    <dt class="text-[11px] font-semibold text-ink-muted">Produk Aktif</dt>
                                    <dd class="text-xl font-extrabold text-ink tabular-nums">{{ $p->active_products_count }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-semibold text-ink-muted">Rating Toko</dt>
                                    <dd class="text-xl font-extrabold text-amber tabular-nums">{{ number_format((float) $p->average_rating, 1) }} ★</dd>
                                </div>
                            </dl>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.public>
