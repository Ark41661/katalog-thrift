@php
    $active = $activeNav ?? '';
    $brandName = $storeName ?? config('catalog.store_name', 'Katalog Thrift');
    $memberUser = auth('member')->user() ?? auth()->user();
@endphp
<header class="topbar">
    <div class="topbar-inner">
        <div style="display:flex;align-items:center;gap:10px;">
            <button
                type="button"
                class="mobile-menu-btn"
                aria-label="Buka menu navigasi"
                onclick="document.getElementById('legacy-mobile-nav')?.classList.toggle('is-open')"
            >☰</button>
            <a href="{{ route('landing') }}" class="topbar-brand">{{ $brandName }}</a>
        </div>
        <nav class="topbar-nav" aria-label="Navigasi utama">
            <a href="{{ route('catalog.index') }}" class="{{ $active === 'katalog' ? 'active' : '' }}">Katalog</a>
            <a href="{{ route('catalog.lookbook') }}" class="{{ $active === 'lookbook' ? 'active' : '' }}">Lookbook</a>
            <a href="{{ route('articles.index') }}" class="{{ $active === 'editorial' ? 'active' : '' }}">Editorial</a>
            <a href="{{ route('community.index') }}" class="{{ $active === 'komunitas' ? 'active' : '' }}">Komunitas</a>
            <a href="{{ route('partners.index') }}" class="{{ $active === 'mitra' ? 'active' : '' }}">Toko Mitra</a>
            <a href="{{ route('catalog.about') }}" class="{{ $active === 'tentang' ? 'active' : '' }}">Tentang</a>
            <a href="{{ route('web-report.create') }}" style="font-size:12px;color:#B91C1C;">Laporkan</a>
            <a href="{{ route('search.index') }}" aria-label="Cari Produk" title="Cari Produk" style="font-size:15px;">🔍</a>
        </nav>
        <div class="topbar-auth">
            @if($memberUser)
                <a href="{{ route('cart.index') }}" class="btn-login" aria-label="Keranjang" title="Keranjang">🛒</a>
                <a href="{{ route('member.profile') }}" class="btn-login">Profil</a>
                <a href="{{ route('wishlist.index') }}" class="btn-login hide-sm">♥ Wishlist</a>
                <a href="{{ route('member.notifications') }}" class="btn-login hide-sm">🔔</a>
                <form method="POST" action="{{ route('member.logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn-login" style="cursor:pointer;background:#fff;font-family:inherit;">Keluar</button>
                </form>
            @else
                <a href="{{ route('member.login') }}" class="btn-login">Masuk</a>
                <a href="{{ route('member.register') }}" class="btn-register">Daftar</a>
            @endif
        </div>
    </div>
    <nav id="legacy-mobile-nav" class="mobile-nav-drawer" aria-label="Navigasi mobile">
        <a href="{{ route('catalog.index') }}">Katalog</a>
        <a href="{{ route('catalog.lookbook') }}">Lookbook</a>
        <a href="{{ route('articles.index') }}">Editorial</a>
        <a href="{{ route('community.index') }}">Komunitas</a>
        <a href="{{ route('partners.index') }}">Toko Mitra</a>
        <a href="{{ route('catalog.about') }}">Tentang</a>
        <a href="{{ route('search.index') }}">Cari Produk</a>
        <a href="{{ route('web-report.create') }}" style="color:#B91C1C;">Laporkan Kendala</a>
    </nav>
</header>
