@php
    $categoryPoints = collect($categoryStats)->map(fn($c) => [
        'label' => $c['label'],
        'value' => (int) $c['count'],
    ]);
@endphp
<x-layouts.dashboard
    role="admin"
    title="Analitik Platform"
    :subtitle="'Statistik menyeluruh platform ' . config('catalog.store_name') . '.'"
    active="analytics"
>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-stat-card label="Total Views Produk" :value="number_format((int) $totalViews)" />
        <x-stat-card label="Total Klik WA" :value="number_format((int) $totalWaClicks)" tone="sage" />
        <x-stat-card label="Total Wishlist" :value="$totalWishlist" tone="amber" />
        <x-stat-card label="Produk Aktif" :value="$totalActiveProducts" tone="cobalt" />
        <x-stat-card label="Produk Terjual" :value="$totalSoldProducts" tone="accent" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Distribusi Kategori Produk</h2>
            <x-bar-chart
                :items="$categoryPoints"
                value-suffix=" item"
                bar-color="bg-charcoal"
                empty-text="Belum ada produk terdaftar."
            />
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Mitra Teratas (Produk Aktif)</h2>
            @if($topPartners->isEmpty())
                <p class="py-6 text-center text-sm text-ink-muted">Belum ada data mitra.</p>
            @else
                <div class="table-wrap">
                    <table class="table-editorial">
                        <thead>
                            <tr><th>#</th><th>Toko</th><th>Aktif</th><th>Rating</th><th>Views</th><th>Followers</th></tr>
                        </thead>
                        <tbody>
                            @foreach($topPartners as $i => $p)
                                <tr>
                                    <td class="tabular-nums">{{ $i + 1 }}</td>
                                    <td class="font-bold">{{ $p->store_name }}</td>
                                    <td class="tabular-nums">{{ $p->products_count }}</td>
                                    <td class="tabular-nums">{{ number_format((float) $p->average_rating, 1) }} ★</td>
                                    <td class="tabular-nums">{{ number_format((int) $p->total_views) }}</td>
                                    <td class="tabular-nums">{{ $p->follower_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
