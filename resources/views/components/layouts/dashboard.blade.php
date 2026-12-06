@props([
    'role' => 'admin',
    'title' => 'Dashboard',
    'subtitle' => null,
    'active' => '',
    'brandName' => null,
    'brandRole' => null,
    'partner' => null,
])
@php
    $isPartner = $role === 'partner';
    $displayBrand = $brandName ?? ($isPartner ? ($partner?->store_name ?? 'Portal Mitra') : config('catalog.store_name', 'Katalog Thrift'));
    $displayRole = $brandRole ?? ($isPartner ? 'Portal Mitra' : 'Super Admin');
    $logoutRoute = $isPartner ? route('partner.logout') : route('admin.logout');

    $navGroups = $isPartner
        ? [
            'Utama' => [
                ['key' => 'dashboard',     'label' => 'Dashboard',         'url' => route('partner.dashboard')],
                ['key' => 'products',      'label' => 'Produk Saya',       'url' => route('partner.products.index')],
                ['key' => 'orders',        'label' => 'Pesanan',           'url' => route('partner.orders.index')],
                ['key' => 'outfits',       'label' => 'Lookbook / Outfit', 'url' => route('partner.outfits.index')],
            ],
            'Keuangan & Analitik' => [
                ['key' => 'sales',         'label' => 'Laporan Penjualan', 'url' => route('partner.sales.index')],
                ['key' => 'analytics',     'label' => 'Analitik Toko',     'url' => route('partner.analytics')],
                ['key' => 'payouts',       'label' => 'Pencairan Dana',    'url' => route('partner.payouts.index')],
            ],
            'Pelanggan & Toko' => [
                ['key' => 'questions',     'label' => 'Pertanyaan Produk', 'url' => route('partner.questions.index')],
                ['key' => 'chat',          'label' => 'Chat Pelanggan',    'url' => route('partner.chat.index')],
                ['key' => 'notifications', 'label' => 'Notifikasi',        'url' => route('partner.notifications')],
                ['key' => 'profile',       'label' => 'Profil Toko',       'url' => route('partner.profile')],
            ],
        ]
        : [
            'Utama' => [
                ['key' => 'dashboard',     'label' => 'Dashboard',         'url' => route('admin.dashboard')],
                ['key' => 'partners',      'label' => 'Kelola Mitra',      'url' => route('admin.partners.index')],
                ['key' => 'products',      'label' => 'Semua Produk',      'url' => route('admin.products.index')],
                ['key' => 'orders',        'label' => 'Pesanan',           'url' => route('admin.orders.index')],
            ],
            'Keuangan' => [
                ['key' => 'payouts',       'label' => 'Pencairan Dana',    'url' => route('admin.payouts.index')],
                ['key' => 'sales',         'label' => 'Laporan Penjualan', 'url' => route('admin.sales.report')],
                ['key' => 'treasury',      'label' => 'Treasury',          'url' => route('admin.treasury.index')],
                ['key' => 'vouchers',      'label' => 'Voucher Promo',     'url' => route('admin.vouchers.index')],
            ],
            'Konten & Komunitas' => [
                ['key' => 'outfits',       'label' => 'Outfit Kurasi',     'url' => route('admin.outfits.index')],
                ['key' => 'articles',      'label' => 'Editorial',         'url' => route('admin.articles.index')],
                ['key' => 'ugc',           'label' => 'Komunitas UGC',     'url' => route('admin.ugc.index')],
                ['key' => 'reviews',       'label' => 'Review',            'url' => route('admin.reviews.index')],
                ['key' => 'badges',        'label' => 'Badges',            'url' => route('admin.badges')],
            ],
            'Sistem & Moderasi' => [
                ['key' => 'analytics',     'label' => 'Analitik',          'url' => route('admin.analytics')],
                ['key' => 'disputes',      'label' => 'Komplain & Retur',  'url' => route('admin.disputes.index')],
                ['key' => 'reports',       'label' => 'Laporan Produk',    'url' => route('admin.reports.index')],
                ['key' => 'web-reports',   'label' => 'Laporan Web',       'url' => route('admin.web-reports.index')],
                ['key' => 'notifications', 'label' => 'Notifikasi',        'url' => route('admin.notifications')],
                ['key' => 'settings',      'label' => 'Pengaturan Toko',   'url' => route('admin.settings.edit')],
            ],
        ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ $displayBrand }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1C1917">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-canvas text-ink">
    <a href="#dashboard-main" class="skip-link">Lewati ke konten utama</a>

    {{-- Desktop Fixed Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-charcoal text-[#FAFAF9] lg:flex">
        <div class="border-b border-charcoal-soft px-5 py-5">
            <a href="{{ $isPartner ? route('partner.dashboard') : route('admin.dashboard') }}" class="flex items-center gap-2 text-sm font-extrabold tracking-[0.14em] text-white uppercase">
                <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full bg-accent" aria-hidden="true"></span>
                <span class="truncate">{{ $displayBrand }}</span>
            </a>
            <p class="mt-1 text-xs text-[#D6D3D1]">{{ $displayRole }}</p>
        </div>

        <nav aria-label="Navigasi dashboard" class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
            @foreach($navGroups as $groupLabel => $items)
                <div>
                    <p class="px-3 pb-1.5 text-[11px] font-bold tracking-widest text-[#A8A29E] uppercase">{{ $groupLabel }}</p>
                    <div class="space-y-0.5">
                        @foreach($items as $item)
                            <a
                                href="{{ $item['url'] }}"
                                class="flex min-h-[40px] items-center rounded-lg px-3 text-sm font-medium transition-colors {{ $active === $item['key'] ? 'bg-accent font-semibold text-white' : 'text-[#E7E5E4] hover:bg-charcoal-soft hover:text-white' }}"
                            >
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if($isPartner && $partner)
                <div class="border-t border-charcoal-soft pt-3">
                    <a href="{{ route('partners.show', $partner->store_slug) }}" target="_blank" rel="noopener noreferrer" class="flex min-h-[40px] items-center rounded-lg px-3 text-sm font-medium text-[#D6D3D1] hover:bg-charcoal-soft hover:text-white">
                        Lihat Toko Publik ↗
                    </a>
                </div>
            @else
                <div class="border-t border-charcoal-soft pt-3">
                    <a href="{{ route('landing') }}" target="_blank" rel="noopener noreferrer" class="flex min-h-[40px] items-center rounded-lg px-3 text-sm font-medium text-[#D6D3D1] hover:bg-charcoal-soft hover:text-white">
                        Lihat Storefront ↗
                    </a>
                </div>
            @endif
        </nav>

        <div class="border-t border-charcoal-soft p-3">
            <form method="POST" action="{{ $logoutRoute }}">
                @csrf
                <button type="submit" class="flex min-h-[44px] w-full items-center justify-center rounded-lg border border-charcoal-soft bg-charcoal-soft/60 px-3 text-sm font-semibold text-[#E7E5E4] transition-colors hover:bg-accent hover:text-white">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile Slide-Over Sidebar --}}
    <div id="dashboard-mobile-drawer" data-drawer data-drawer-side="left" aria-hidden="true" class="fixed inset-0 z-50 hidden lg:hidden">
        <div data-drawer-backdrop class="fixed inset-0 bg-charcoal/60 backdrop-blur-xs"></div>
        <div data-drawer-panel class="fixed inset-y-0 left-0 flex w-72 max-w-[85vw] -translate-x-full flex-col bg-charcoal text-[#FAFAF9] shadow-2xl transition-transform duration-200">
            <div class="flex items-center justify-between border-b border-charcoal-soft px-4 py-4">
                <div class="min-w-0">
                    <p class="truncate text-sm font-extrabold tracking-[0.12em] text-white uppercase">{{ $displayBrand }}</p>
                    <p class="text-xs text-[#D6D3D1]">{{ $displayRole }}</p>
                </div>
                <button type="button" data-drawer-close aria-label="Tutup sidebar" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-[#D6D3D1] hover:bg-charcoal-soft hover:text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <nav aria-label="Navigasi mobile dashboard" class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
                @foreach($navGroups as $groupLabel => $items)
                    <div>
                        <p class="px-3 pb-1.5 text-[11px] font-bold tracking-widest text-[#A8A29E] uppercase">{{ $groupLabel }}</p>
                        <div class="space-y-0.5">
                            @foreach($items as $item)
                                <a href="{{ $item['url'] }}" class="flex min-h-[44px] items-center rounded-lg px-3 text-sm font-medium {{ $active === $item['key'] ? 'bg-accent font-semibold text-white' : 'text-[#E7E5E4] hover:bg-charcoal-soft hover:text-white' }}">
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>
            <div class="border-t border-charcoal-soft p-3">
                <form method="POST" action="{{ $logoutRoute }}">
                    @csrf
                    <button type="submit" class="flex min-h-[44px] w-full items-center justify-center rounded-lg bg-charcoal-soft px-3 text-sm font-semibold text-white hover:bg-accent">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Main Wrapper --}}
    <div class="flex min-h-screen flex-col lg:pl-64">
        {{-- Mobile Header --}}
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-border bg-surface/95 px-4 backdrop-blur-md lg:hidden">
            <button type="button" data-drawer-open="dashboard-mobile-drawer" aria-label="Buka menu dashboard" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-border bg-surface text-ink hover:bg-surface-muted">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <span class="truncate text-sm font-bold text-ink">{{ $title }}</span>
            <a href="{{ route('landing') }}" class="text-xs font-semibold text-accent hover:underline">Toko</a>
        </header>

        <main id="dashboard-main" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="mx-auto max-w-6xl">
                <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 class="text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">{{ $title }}</h1>
                        @if($subtitle)
                            <p class="mt-1 text-sm text-ink-muted">{{ $subtitle }}</p>
                        @endif
                    </div>
                    @isset($actions)
                        <div class="flex flex-wrap items-center gap-2">
                            {{ $actions }}
                        </div>
                    @endisset
                </div>

                @if(session('success'))
                    <div role="status" class="mb-5 rounded-xl border border-sage/30 bg-sage-tint/70 px-4 py-3 text-sm font-medium text-sage">
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div role="alert" class="mb-5 rounded-xl border border-accent/30 bg-accent-tint px-4 py-3 text-sm font-medium text-accent">
                        {{ session('error') }}
                    </div>
                @endif
                @if($errors->any())
                    <div role="alert" class="mb-5 rounded-xl border border-accent/30 bg-accent-tint px-4 py-3 text-sm text-accent">
                        <p class="font-bold">Periksa kembali input berikut:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </main>
    </div>

    @stack('scripts')
</body>
</html>
