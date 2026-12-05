<x-layouts.auth title="Login Mitra Toko" subtitle="Kelola produk, pesanan, analitik, dan pencairan dana toko Anda." badge="Portal Mitra">
    <form method="POST" action="{{ route('partner.login.submit') }}" class="space-y-4">
        @csrf
        <div>
            <label for="partner-email" class="label-editorial">Email Mitra</label>
            <input id="partner-email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input-editorial">
        </div>

        <div>
            <label for="partner-password" class="label-editorial">Password</label>
            <input id="partner-password" type="password" name="password" required autocomplete="current-password" class="input-editorial">
        </div>

        <button type="submit" class="btn-charcoal w-full">Masuk ke Dashboard Mitra</button>
    </form>

    <div class="mt-5 border-t border-border pt-4 text-center text-sm text-ink-muted">
        Belum terdaftar sebagai mitra? <a href="{{ route('partner.register') }}" class="font-bold text-accent hover:underline">Daftar jadi mitra</a>
    </div>
</x-layouts.auth>
