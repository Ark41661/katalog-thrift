@props([
    'title' => null,
    'description' => null,
    'activeNav' => '',
    'ogImage' => null,
    'storeName' => null,
])
@php
    $brandName = $storeName ?? config('catalog.store_name', 'ThriftHub');
    $pageTitle = $title ? "{$title} — {$brandName}" : $brandName;
    $metaDescription = $description ?? config('catalog.store_tagline', 'Platform kurasi thrift & preloved fashion multi-mitra terpercaya.');
    $memberUser = auth('member')->user() ?? auth()->user();
    $cartBadgeCount = $memberUser ? (int) \App\Models\Cart::where('user_id', $memberUser->id)->sum('quantity') : 0;
    $unreadNotifCount = $memberUser ? (int) $memberUser->unreadNotifications()->count() : 0;
    $primaryNavLinks = [
        ['key' => 'katalog',  'label' => 'Katalog',    'url' => route('catalog.index')],
        ['key' => 'lookbook', 'label' => 'Lookbook',   'url' => route('catalog.lookbook')],
        ['key' => 'mitra',    'label' => 'Toko Mitra', 'url' => route('partners.index')],
    ];
    $moreNavLinks = [
        ['key' => 'editorial', 'label' => 'Editorial', 'url' => route('articles.index')],
        ['key' => 'komunitas', 'label' => 'Komunitas', 'url' => route('community.index')],
        ['key' => 'tentang',   'label' => 'Tentang',   'url' => route('catalog.about')],
        ['key' => 'laporkan',  'label' => 'Laporkan',  'url' => route('web-report.create')],
    ];
    $navLinks = array_merge($primaryNavLinks, array_slice($moreNavLinks, 0, 3));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @if($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#1C1917">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/thrifthub-mark.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-canvas text-ink">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    {{-- Sticky Top Navigation --}}
    <header class="sticky top-0 z-40 border-b border-border bg-surface/95 backdrop-blur-md">
        <div class="container-editorial flex h-16 items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                {{-- Mobile Menu Trigger (visible < lg) --}}
                <button
                    type="button"
                    data-drawer-open="public-mobile-drawer"
                    aria-label="Buka menu navigasi"
                    aria-controls="public-mobile-drawer"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-border bg-surface px-3 text-xs font-bold text-ink transition-colors hover:bg-surface-muted lg:hidden"
                >
                    Menu
                </button>

                <a href="{{ route('landing') }}" class="flex items-center gap-2.5 text-base font-extrabold tracking-[0.16em] text-ink uppercase sm:text-lg">
                    <img src="{{ asset('images/thrifthub-mark.svg') }}" alt="{{ $brandName }} Logo" width="32" height="32" class="h-8 w-8 rounded-lg border border-border object-cover">
                    <span>{{ $brandName }}</span>
                </a>
            </div>

            {{-- Minimalist Desktop Navigation (Primary + Collapsible "Lainnya") --}}
            <nav aria-label="Navigasi utama" class="hidden items-center gap-1 lg:flex">
                @foreach($primaryNavLinks as $link)
                    <a
                        href="{{ $link['url'] }}"
                        class="rounded-lg px-3 py-2 text-sm font-semibold transition-colors {{ $activeNav === $link['key'] ? 'bg-accent-tint text-accent' : 'text-ink-muted hover:bg-surface-muted hover:text-ink' }}"
                    >
                        {{ $link['label'] }}
                    </a>
                @endforeach

                <details class="relative" data-public-dropdown>
                    <summary class="flex cursor-pointer list-none items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-ink-muted transition-colors hover:bg-surface-muted hover:text-ink">
                        <span>Lainnya</span>
                        <span class="text-[10px]">▾</span>
                    </summary>
                    <div class="absolute right-0 z-50 mt-1.5 w-44 rounded-xl border border-border bg-surface p-1.5 shadow-xl">
                        @foreach($moreNavLinks as $link)
                            <a
                                href="{{ $link['url'] }}"
                                class="block rounded-lg px-3 py-2 text-xs font-semibold transition-colors {{ $activeNav === $link['key'] ? 'bg-accent-tint text-accent' : 'text-ink hover:bg-surface-muted' }}"
                            >
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </div>
                </details>
            </nav>

            {{-- Right Actions (Clean Text-Only) --}}
            <div class="flex items-center gap-1.5 sm:gap-2">
                <a
                    href="{{ route('search.index') }}"
                    class="inline-flex min-h-[38px] items-center rounded-lg px-2.5 text-xs font-semibold text-ink-muted transition-colors hover:bg-surface-muted hover:text-ink sm:text-sm"
                >
                    Cari
                </a>

                @if($memberUser)
                    <a href="{{ route('cart.index') }}" class="inline-flex min-h-[38px] items-center gap-1.5 rounded-lg border border-border bg-surface px-3 text-xs font-semibold text-ink transition-colors hover:bg-surface-muted sm:text-sm">
                        <span>Keranjang</span>
                        @if($cartBadgeCount > 0)
                            <span data-cart-badge class="inline-flex min-w-[18px] items-center justify-center rounded-full bg-accent px-1.5 py-0.5 text-[10px] font-extrabold leading-none text-white tabular-nums">
                                {{ $cartBadgeCount > 99 ? '99+' : $cartBadgeCount }}
                            </span>
                        @endif
                    </a>
                    <a href="{{ route('member.notifications') }}" class="hidden min-h-[38px] items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-ink-muted transition-colors hover:bg-surface-muted hover:text-ink md:inline-flex sm:text-sm">
                        <span>Notifikasi</span>
                        @if($unreadNotifCount > 0)
                            <span data-notif-badge class="inline-flex min-w-[18px] items-center justify-center rounded-full bg-accent px-1.5 py-0.5 text-[10px] font-extrabold leading-none text-white tabular-nums">
                                {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
                            </span>
                        @endif
                    </a>
                    {{-- Minimalist Collapsible Account Dropdown (Text-Only) --}}
                    <details class="relative hidden sm:block" data-public-dropdown>
                        <summary class="flex min-h-[38px] cursor-pointer list-none items-center gap-1.5 rounded-lg border border-border bg-surface px-3 text-xs font-semibold text-ink transition-colors hover:bg-surface-muted sm:text-sm">
                            <span class="max-w-[96px] truncate">{{ $memberUser->name }}</span>
                            <span class="text-[10px] text-ink-muted">▾</span>
                        </summary>
                        <div class="absolute right-0 z-50 mt-1.5 w-48 rounded-xl border border-border bg-surface p-1.5 text-xs font-semibold shadow-xl">
                            <a href="{{ route('member.profile') }}" class="block rounded-lg px-3 py-2 text-ink hover:bg-surface-muted">Profil & Alamat</a>
                            <a href="{{ route('orders.index') }}" class="block rounded-lg px-3 py-2 text-ink hover:bg-surface-muted">Pesanan Saya</a>
                            <a href="{{ route('wishlist.index') }}" class="block rounded-lg px-3 py-2 text-ink hover:bg-surface-muted">Wishlist & Outfit</a>
                            <a href="{{ route('member.chat.index') }}" class="block rounded-lg px-3 py-2 text-ink hover:bg-surface-muted">Chat Toko</a>
                            <div class="my-1 border-t border-border"></div>
                            <form method="POST" action="{{ route('member.logout') }}">
                                @csrf
                                <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-accent hover:bg-accent-tint">Keluar</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('member.login') }}" class="inline-flex min-h-[38px] items-center rounded-lg border border-border-strong bg-surface px-3.5 text-sm font-semibold text-ink transition-colors hover:bg-surface-muted">
                        Masuk
                    </a>
                    <a href="{{ route('member.register') }}" class="hidden min-h-[38px] items-center rounded-lg bg-charcoal px-4 text-sm font-semibold text-white transition-colors hover:bg-charcoal-soft sm:inline-flex">
                        Daftar
                    </a>
                @endif
            </div>
        </div>
    </header>

    {{-- Mobile Slide-Over Navigation Drawer --}}
    <div id="public-mobile-drawer" data-drawer data-drawer-side="left" aria-hidden="true" class="fixed inset-0 z-50 hidden lg:hidden">
        <div data-drawer-backdrop class="fixed inset-0 bg-charcoal/55 backdrop-blur-xs"></div>
        <div data-drawer-panel class="fixed inset-y-0 left-0 flex w-80 max-w-[85vw] -translate-x-full flex-col bg-surface shadow-2xl transition-transform duration-200">
            <div class="flex h-16 items-center justify-between border-b border-border px-4">
                <a href="{{ route('landing') }}" class="flex items-center gap-2 text-base font-extrabold tracking-[0.14em] text-ink uppercase">
                    <img src="{{ asset('images/thrifthub-mark.svg') }}" alt="{{ $brandName }} Logo" width="28" height="28" class="h-7 w-7 rounded-md border border-border object-cover">
                    <span>{{ $brandName }}</span>
                </a>
                <button type="button" data-drawer-close aria-label="Tutup menu" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-ink-muted hover:bg-surface-muted hover:text-ink">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav aria-label="Menu mobile" class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-3 py-4">
                <div class="space-y-1">
                    @foreach($navLinks as $link)
                        <a href="{{ $link['url'] }}" class="flex min-h-[44px] items-center rounded-lg px-3.5 text-sm font-semibold {{ $activeNav === $link['key'] ? 'bg-accent-tint text-accent' : 'text-ink hover:bg-surface-muted' }}">
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                    <a href="{{ route('search.index') }}" class="flex min-h-[44px] items-center rounded-lg px-3.5 text-sm font-semibold text-ink hover:bg-surface-muted">
                        Cari Produk
                    </a>
                    <a href="{{ route('partner.register') }}" class="flex min-h-[44px] items-center rounded-lg px-3.5 text-sm font-semibold text-sage hover:bg-sage-tint/60">
                        Jadi Mitra Toko
                    </a>
                    <a href="{{ route('web-report.create') }}" class="flex min-h-[44px] items-center rounded-lg px-3.5 text-sm font-semibold text-accent hover:bg-accent-tint">
                        Laporkan Kendala
                    </a>
                </div>

                @if($memberUser)
                    <div class="mt-6 border-t border-border pt-4">
                        <p class="px-3.5 pb-2 text-xs font-bold tracking-wider text-ink-muted uppercase">Akun Member</p>
                        <div class="space-y-1">
                            <a href="{{ route('member.profile') }}" class="flex min-h-[44px] items-center rounded-lg px-3.5 text-sm font-semibold text-ink hover:bg-surface-muted">Profil Saya</a>
                            <a href="{{ route('orders.index') }}" class="flex min-h-[44px] items-center rounded-lg px-3.5 text-sm font-semibold text-ink hover:bg-surface-muted">Pesanan Saya</a>
                            <a href="{{ route('cart.index') }}" class="flex min-h-[44px] items-center justify-between rounded-lg px-3.5 text-sm font-semibold text-ink hover:bg-surface-muted">
                                <span>Keranjang</span>
                                @if($cartBadgeCount > 0)
                                    <span class="rounded-full bg-accent px-2 py-0.5 text-[11px] font-extrabold text-white">{{ $cartBadgeCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('wishlist.index') }}" class="flex min-h-[44px] items-center rounded-lg px-3.5 text-sm font-semibold text-ink hover:bg-surface-muted">Wishlist</a>
                            <a href="{{ route('member.notifications') }}" class="flex min-h-[44px] items-center justify-between rounded-lg px-3.5 text-sm font-semibold text-ink hover:bg-surface-muted">
                                <span>Notifikasi</span>
                                @if($unreadNotifCount > 0)
                                    <span class="rounded-full bg-accent px-2 py-0.5 text-[11px] font-extrabold text-white">{{ $unreadNotifCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('member.chat.index') }}" class="flex min-h-[44px] items-center rounded-lg px-3.5 text-sm font-semibold text-ink hover:bg-surface-muted">Chat Toko</a>
                        </div>
                        <form method="POST" action="{{ route('member.logout') }}" class="mt-3 px-2">
                            @csrf
                            <button type="submit" class="btn-secondary w-full">Keluar</button>
                        </form>
                    </div>
                @else
                    <div class="mt-6 flex flex-col gap-2 border-t border-border px-2 pt-4">
                        <a href="{{ route('member.login') }}" class="btn-secondary w-full">Masuk</a>
                        <a href="{{ route('member.register') }}" class="btn-charcoal w-full">Daftar Member</a>
                    </div>
                @endif
            </nav>
        </div>
    </div>

    {{-- Global Flash Notifications --}}
    @if(session('success') || session('error') || session('info'))
        <div class="container-editorial pt-4">
            @if(session('success'))
                <div role="status" class="rounded-xl border border-sage/30 bg-sage-tint/70 px-4 py-3 text-sm font-medium text-sage">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div role="alert" class="rounded-xl border border-accent/30 bg-accent-tint px-4 py-3 text-sm font-medium text-accent">
                    {{ session('error') }}
                </div>
            @endif
            @if(session('info'))
                <div role="status" class="rounded-xl border border-cobalt/30 bg-cobalt-tint px-4 py-3 text-sm font-medium text-cobalt">
                    {{ session('info') }}
                </div>
            @endif
        </div>
    @endif

    {{-- Main Content --}}
    <main id="main-content" class="flex-1">
        {{ $slot }}
    </main>

    {{-- Unified Editorial Footer --}}
    <footer class="mt-16 border-t border-charcoal-soft bg-charcoal text-[#FAFAF9]">
        <div class="container-editorial py-12">
            <div class="grid gap-8 md:grid-cols-4">
                <div class="md:col-span-2">
                    <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5 text-lg font-extrabold tracking-[0.16em] text-white uppercase">
                        <img src="{{ asset('images/thrifthub-mark.svg') }}" alt="{{ $brandName }} Logo" width="32" height="32" class="h-8 w-8 rounded-lg object-cover">
                        <span>{{ $brandName }}</span>
                    </a>
                    <p class="mt-3 max-w-md text-sm leading-relaxed text-[#D6D3D1]">
                        {{ config('catalog.store_tagline', 'Platform kurasi thrift & preloved fashion multi-mitra yang berkelanjutan dan transparan.') }}
                    </p>
                </div>

                <div>
                    <h2 class="text-xs font-bold tracking-widest text-[#A8A29E] uppercase">Jelajahi</h2>
                    <ul class="mt-3 space-y-2 text-sm text-[#E7E5E4]">
                        <li><a href="{{ route('catalog.index') }}" class="hover:text-white hover:underline">Katalog Produk</a></li>
                        <li><a href="{{ route('catalog.lookbook') }}" class="hover:text-white hover:underline">Lookbook Kurasi</a></li>
                        <li><a href="{{ route('articles.index') }}" class="hover:text-white hover:underline">Editorial Fashion</a></li>
                        <li><a href="{{ route('community.index') }}" class="hover:text-white hover:underline">Komunitas</a></li>
                        <li><a href="{{ route('partners.index') }}" class="hover:text-white hover:underline">Direktori Toko Mitra</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="text-xs font-bold tracking-widest text-[#A8A29E] uppercase">Mitra & Bantuan</h2>
                    <ul class="mt-3 space-y-2 text-sm text-[#E7E5E4]">
                        <li><a href="{{ route('partner.register') }}" class="hover:text-white hover:underline">Daftar Jadi Mitra</a></li>
                        <li><a href="{{ route('partner.login') }}" class="hover:text-white hover:underline">Portal Mitra</a></li>
                        <li><a href="{{ route('catalog.about') }}" class="hover:text-white hover:underline">Tentang Kami</a></li>
                        <li><a href="{{ route('web-report.create') }}" class="hover:text-white hover:underline">Laporkan Kendala</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-charcoal-soft pt-6 text-xs text-[#D6D3D1] sm:flex-row">
                <p>&copy; {{ date('Y') }} {{ $brandName }}. Sustainable Preloved Fashion.</p>
                <p>Dibangun untuk kenyamanan belanja di desktop & mobile.</p>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('click', (e) => {
            document.querySelectorAll('details[data-public-dropdown][open]').forEach(el => {
                if (!el.contains(e.target)) el.removeAttribute('open');
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
