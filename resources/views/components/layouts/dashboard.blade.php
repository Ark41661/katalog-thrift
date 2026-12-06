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
            'utama' => [
                'label' => 'Utama',
                'items' => [
                    ['key' => 'dashboard', 'icon' => '📊', 'label' => 'Dashboard',         'url' => route('partner.dashboard')],
                    ['key' => 'products',  'icon' => '📦', 'label' => 'Produk Saya',       'url' => route('partner.products.index')],
                    ['key' => 'orders',    'icon' => '🧾', 'label' => 'Pesanan',           'url' => route('partner.orders.index')],
                    ['key' => 'outfits',   'icon' => '✨', 'label' => 'Lookbook / Outfit', 'url' => route('partner.outfits.index')],
                ],
            ],
            'keuangan' => [
                'label' => 'Keuangan & Analitik',
                'items' => [
                    ['key' => 'sales',     'icon' => '📈', 'label' => 'Laporan Penjualan', 'url' => route('partner.sales.index')],
                    ['key' => 'analytics', 'icon' => '📉', 'label' => 'Analitik Toko',     'url' => route('partner.analytics')],
                    ['key' => 'payouts',   'icon' => '💸', 'label' => 'Pencairan Dana',    'url' => route('partner.payouts.index')],
                ],
            ],
            'toko' => [
                'label' => 'Pelanggan & Toko',
                'items' => [
                    ['key' => 'questions',     'icon' => '❓', 'label' => 'Pertanyaan Produk', 'url' => route('partner.questions.index')],
                    ['key' => 'chat',          'icon' => '💬', 'label' => 'Chat Pelanggan',    'url' => route('partner.chat.index')],
                    ['key' => 'notifications', 'icon' => '🔔', 'label' => 'Notifikasi',        'url' => route('partner.notifications')],
                    ['key' => 'profile',       'icon' => '🏪', 'label' => 'Profil Toko',       'url' => route('partner.profile')],
                ],
            ],
        ]
        : [
            'utama' => [
                'label' => 'Utama',
                'items' => [
                    ['key' => 'dashboard', 'icon' => '📊', 'label' => 'Dashboard',    'url' => route('admin.dashboard')],
                    ['key' => 'partners',  'icon' => '🏪', 'label' => 'Kelola Mitra', 'url' => route('admin.partners.index')],
                    ['key' => 'products',  'icon' => '📦', 'label' => 'Semua Produk', 'url' => route('admin.products.index')],
                    ['key' => 'orders',    'icon' => '🧾', 'label' => 'Pesanan',      'url' => route('admin.orders.index')],
                ],
            ],
            'keuangan' => [
                'label' => 'Keuangan',
                'items' => [
                    ['key' => 'payouts',  'icon' => '💸', 'label' => 'Pencairan Dana',    'url' => route('admin.payouts.index')],
                    ['key' => 'sales',    'icon' => '📈', 'label' => 'Laporan Penjualan', 'url' => route('admin.sales.report')],
                    ['key' => 'treasury', 'icon' => '🏦', 'label' => 'Treasury',          'url' => route('admin.treasury.index')],
                    ['key' => 'vouchers', 'icon' => '🎟', 'label' => 'Voucher Promo',     'url' => route('admin.vouchers.index')],
                ],
            ],
            'konten' => [
                'label' => 'Konten & Komunitas',
                'items' => [
                    ['key' => 'outfits',  'icon' => '✨', 'label' => 'Outfit Kurasi', 'url' => route('admin.outfits.index')],
                    ['key' => 'articles', 'icon' => '📝', 'label' => 'Editorial',     'url' => route('admin.articles.index')],
                    ['key' => 'ugc',      'icon' => '📸', 'label' => 'Komunitas UGC', 'url' => route('admin.ugc.index')],
                    ['key' => 'reviews',  'icon' => '⭐', 'label' => 'Review',        'url' => route('admin.reviews.index')],
                    ['key' => 'badges',   'icon' => '🏆', 'label' => 'Badges',        'url' => route('admin.badges')],
                ],
            ],
            'sistem' => [
                'label' => 'Sistem & Moderasi',
                'items' => [
                    ['key' => 'analytics',     'icon' => '📉', 'label' => 'Analitik',         'url' => route('admin.analytics')],
                    ['key' => 'disputes',      'icon' => '⚖️', 'label' => 'Komplain & Retur', 'url' => route('admin.disputes.index')],
                    ['key' => 'reports',       'icon' => '🚩', 'label' => 'Laporan Produk',   'url' => route('admin.reports.index')],
                    ['key' => 'web-reports',   'icon' => '🌐', 'label' => 'Laporan Web',      'url' => route('admin.web-reports.index')],
                    ['key' => 'notifications', 'icon' => '🔔', 'label' => 'Notifikasi',       'url' => route('admin.notifications')],
                    ['key' => 'logs',          'icon' => '📜', 'label' => 'Log Aktivitas',    'url' => route('admin.logs.index')],
                    ['key' => 'settings',      'icon' => '⚙️', 'label' => 'Pengaturan Toko',  'url' => route('admin.settings.edit')],
                ],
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
    <style>
        /* Collapsible Desktop Sidebar Rail */
        @media (min-width: 1024px) {
            body.sidebar-collapsed #desktop-sidebar { width: 4.5rem; }
            body.sidebar-collapsed #dashboard-wrapper { padding-left: 4.5rem; }
            body.sidebar-collapsed .sb-text,
            body.sidebar-collapsed .sb-group-head { display: none !important; }
            body.sidebar-collapsed .sb-group-list { display: block !important; }
            body.sidebar-collapsed .sb-link { justify-content: center; padding-left: 0; padding-right: 0; }
            body.sidebar-collapsed .sb-brand-row { justify-content: center; padding-left: 0.5rem; padding-right: 0.5rem; }
            body.sidebar-collapsed .sb-brand-link { display: none; }
        }
    </style>
    @stack('head')
</head>
<body class="min-h-screen bg-canvas text-ink">
    <script>
        if (localStorage.getItem('sidebar_collapsed_{{ $role }}') === '1') {
            document.body.classList.add('sidebar-collapsed');
        }
    </script>
    <a href="#dashboard-main" class="skip-link">Lewati ke konten utama</a>

    {{-- Desktop Fixed Collapsible Sidebar --}}
    <aside id="desktop-sidebar" class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-charcoal text-[#FAFAF9] transition-all duration-200 lg:flex">
        <div class="sb-brand-row flex items-center justify-between gap-2 border-b border-charcoal-soft px-4 py-4">
            <a href="{{ $isPartner ? route('partner.dashboard') : route('admin.dashboard') }}" class="sb-brand-link min-w-0 flex-1">
                <span class="flex items-center gap-2 text-sm font-extrabold tracking-[0.14em] text-white uppercase">
                    <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full bg-accent" aria-hidden="true"></span>
                    <span class="truncate">{{ $displayBrand }}</span>
                </span>
                <span class="mt-0.5 block truncate text-[11px] text-[#D6D3D1]">{{ $displayRole }}</span>
            </a>

            <button
                type="button"
                data-sidebar-collapse
                onclick="toggleDesktopSidebar()"
                title="Perkecil / Perluas Sidebar"
                aria-label="Perkecil atau perluas sidebar"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-charcoal-soft bg-charcoal-soft/50 text-xs font-bold text-[#E7E5E4] transition-colors hover:bg-charcoal-soft hover:text-white"
            >
                <span id="sb-collapse-icon">«</span>
            </button>
        </div>

        <nav aria-label="Navigasi dashboard" class="flex-1 space-y-2 overflow-y-auto px-2.5 py-3">
            @foreach($navGroups as $groupKey => $group)
                @php
                    $hasActive = collect($group['items'])->contains(fn($i) => $i['key'] === $active);
                    $defaultOpen = $groupKey === 'utama' || $hasActive;
                @endphp
                <div data-nav-group="{{ $role }}_{{ $groupKey }}" class="border-b border-charcoal-soft/40 pb-2 last:border-0">
                    <button
                        type="button"
                        onclick="toggleNavGroup('{{ $role }}_{{ $groupKey }}')"
                        aria-expanded="{{ $defaultOpen ? 'true' : 'false' }}"
                        class="sb-group-head flex w-full items-center justify-between rounded-md px-2.5 py-1.5 text-left text-[11px] font-bold tracking-widest text-[#A8A29E] uppercase transition-colors hover:text-white"
                    >
                        <span class="truncate">{{ $group['label'] }}</span>
                        <span data-chevron class="text-[10px] transition-transform duration-150 {{ $defaultOpen ? '' : '-rotate-90' }}">▾</span>
                    </button>

                    <div data-group-items class="sb-group-list mt-1 space-y-0.5 {{ $defaultOpen ? '' : 'hidden' }}">
                        @foreach($group['items'] as $item)
                            <a
                                href="{{ $item['url'] }}"
                                title="{{ $item['label'] }}"
                                class="sb-link flex min-h-[38px] items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium transition-colors {{ $active === $item['key'] ? 'bg-accent font-semibold text-white' : 'text-[#E7E5E4] hover:bg-charcoal-soft hover:text-white' }}"
                            >
                                <span class="shrink-0 text-base leading-none" aria-hidden="true">{{ $item['icon'] }}</span>
                                <span class="sb-text truncate">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="pt-1">
                @if($isPartner && $partner)
                    <a href="{{ route('partners.show', $partner->store_slug) }}" target="_blank" rel="noopener noreferrer" title="Lihat Toko Publik" class="sb-link flex min-h-[38px] items-center gap-2.5 rounded-lg px-2.5 text-xs font-medium text-[#D6D3D1] hover:bg-charcoal-soft hover:text-white">
                        <span aria-hidden="true">↗</span>
                        <span class="sb-text truncate">Lihat Toko Publik</span>
                    </a>
                @else
                    <a href="{{ route('landing') }}" target="_blank" rel="noopener noreferrer" title="Lihat Storefront" class="sb-link flex min-h-[38px] items-center gap-2.5 rounded-lg px-2.5 text-xs font-medium text-[#D6D3D1] hover:bg-charcoal-soft hover:text-white">
                        <span aria-hidden="true">↗</span>
                        <span class="sb-text truncate">Lihat Storefront</span>
                    </a>
                @endif
            </div>
        </nav>

        <div class="border-t border-charcoal-soft p-2.5">
            <form method="POST" action="{{ $logoutRoute }}">
                @csrf
                <button type="submit" title="Keluar" class="sb-link flex min-h-[40px] w-full items-center justify-center gap-2 rounded-lg border border-charcoal-soft bg-charcoal-soft/60 px-2.5 text-xs font-semibold text-[#E7E5E4] transition-colors hover:bg-accent hover:text-white">
                    <span aria-hidden="true">⎋</span>
                    <span class="sb-text">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile Slide-Over Sidebar with Collapsible Groups --}}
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
            <nav aria-label="Navigasi mobile dashboard" class="flex-1 space-y-2 overflow-y-auto px-3 py-4">
                @foreach($navGroups as $groupKey => $group)
                    @php
                        $hasActive = collect($group['items'])->contains(fn($i) => $i['key'] === $active);
                        $defaultOpen = $groupKey === 'utama' || $hasActive;
                    @endphp
                    <details class="border-b border-charcoal-soft/40 pb-2 last:border-0" @open($defaultOpen)>
                        <summary class="flex cursor-pointer list-none items-center justify-between rounded-md px-2.5 py-2 text-[11px] font-bold tracking-widest text-[#A8A29E] uppercase hover:text-white">
                            <span>{{ $group['label'] }}</span>
                            <span>▾</span>
                        </summary>
                        <div class="mt-1 space-y-0.5">
                            @foreach($group['items'] as $item)
                                <a href="{{ $item['url'] }}" class="flex min-h-[42px] items-center gap-2.5 rounded-lg px-3 text-sm font-medium {{ $active === $item['key'] ? 'bg-accent font-semibold text-white' : 'text-[#E7E5E4] hover:bg-charcoal-soft hover:text-white' }}">
                                    <span aria-hidden="true">{{ $item['icon'] }}</span>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </details>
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
    <div id="dashboard-wrapper" class="flex min-h-screen flex-col transition-all duration-200 lg:pl-64">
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
                    <div role="alert" class="mb-5 rounded-xl border border-accent/30 bg-accent-tint px-4 py-3 text-sm font-medium text-accent">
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

    <script>
        (function () {
            const roleKey = '{{ $role }}';
            const collapseKey = 'sidebar_collapsed_' + roleKey;

            function syncCollapseIcon() {
                const icon = document.getElementById('sb-collapse-icon');
                if (icon) {
                    icon.textContent = document.body.classList.contains('sidebar-collapsed') ? '»' : '«';
                }
            }

            window.toggleDesktopSidebar = function () {
                const collapsed = document.body.classList.toggle('sidebar-collapsed');
                localStorage.setItem(collapseKey, collapsed ? '1' : '0');
                syncCollapseIcon();
            };

            window.toggleNavGroup = function (groupId) {
                const wrap = document.querySelector(`[data-nav-group="${groupId}"]`);
                if (!wrap) return;
                const list = wrap.querySelector('[data-group-items]');
                const btn = wrap.querySelector('.sb-group-head');
                const chev = wrap.querySelector('[data-chevron]');
                const willHide = !list.classList.contains('hidden');
                list.classList.toggle('hidden', willHide);
                if (btn) btn.setAttribute('aria-expanded', willHide ? 'false' : 'true');
                if (chev) chev.classList.toggle('-rotate-90', willHide);
                localStorage.setItem('nav_group_' + groupId, willHide ? '0' : '1');
            };

            // Restore persisted group expand/collapse states (always keep active group open)
            document.querySelectorAll('[data-nav-group]').forEach(wrap => {
                const id = wrap.getAttribute('data-nav-group');
                const saved = localStorage.getItem('nav_group_' + id);
                const hasActive = wrap.querySelector('.bg-accent') !== null;
                if (saved === null || hasActive) return;
                const list = wrap.querySelector('[data-group-items]');
                const btn = wrap.querySelector('.sb-group-head');
                const chev = wrap.querySelector('[data-chevron]');
                const isClosed = saved === '0';
                list.classList.toggle('hidden', isClosed);
                if (btn) btn.setAttribute('aria-expanded', isClosed ? 'false' : 'true');
                if (chev) chev.classList.toggle('-rotate-90', isClosed);
            });

            syncCollapseIcon();
        })();
    </script>

    @stack('scripts')
</body>
</html>
