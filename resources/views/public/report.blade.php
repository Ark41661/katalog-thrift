<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporkan Kendala — {{ $storeName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/thrifthub-mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-canvas text-ink">
    {{-- Minimal Header (without catalog/lookbook/community nav clutter) --}}
    <header class="border-b border-border bg-surface">
        <div class="container-editorial flex h-14 items-center justify-between gap-3">
            <a href="{{ route('landing') }}" class="flex items-center gap-2 text-sm font-extrabold tracking-[0.14em] text-ink uppercase">
                <img src="{{ asset('images/thrifthub-mark.svg') }}" alt="{{ $storeName }} Logo" width="24" height="24" class="h-6 w-6 rounded-md border border-border object-cover">
                <span>{{ $storeName }}</span>
            </a>
            <a href="{{ route('landing') }}" class="text-xs font-semibold text-ink-muted hover:text-ink">
                ← Kembali
            </a>
        </div>
    </header>

    <main class="container-editorial max-w-xl flex-1 py-10">
        <h1 class="text-2xl font-extrabold tracking-tight text-ink">Laporkan Kendala</h1>
        <p class="mt-1 text-xs leading-relaxed text-ink-muted">
            Kirim laporan bug, saran perbaikan, atau konten bermasalah di {{ $storeName }}.
        </p>

        @if(session('success'))
            <div role="status" class="mt-5 rounded-xl border border-sage/30 bg-sage-tint/70 px-4 py-3 text-xs font-semibold text-sage">
                {{ session('success') }}
            </div>
        @endif

        <div class="card-surface mt-5 p-5 sm:p-6">
            <form method="POST" action="{{ route('web-report.store') }}" class="space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="r-name" class="label-editorial">Nama *</label>
                        <input id="r-name" type="text" name="name" value="{{ old('name', auth()->user()->name ?? '') }}" required maxlength="100" class="input-editorial">
                        @error('name')<p class="mt-1 text-xs text-accent">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="r-email" class="label-editorial">Email *</label>
                        <input id="r-email" type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" required maxlength="100" class="input-editorial">
                        @error('email')<p class="mt-1 text-xs text-accent">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="r-cat" class="label-editorial">Kategori *</label>
                    <select id="r-cat" name="category" required class="input-editorial">
                        <option value="">— Pilih kategori —</option>
                        <option value="bug" @selected(old('category') === 'bug')>Bug / Error</option>
                        <option value="saran" @selected(old('category') === 'saran')>Saran</option>
                        <option value="konten_tidak_pantas" @selected(old('category') === 'konten_tidak_pantas')>Konten Tidak Pantas</option>
                        <option value="penyalahgunaan" @selected(old('category') === 'penyalahgunaan')>Penyalahgunaan</option>
                        <option value="lainnya" @selected(old('category') === 'lainnya')>Lainnya</option>
                    </select>
                    @error('category')<p class="mt-1 text-xs text-accent">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="r-msg" class="label-editorial">Pesan *</label>
                    <textarea id="r-msg" name="message" rows="4" required maxlength="1000" placeholder="Jelaskan kendala atau saranmu secara singkat..." class="input-editorial">{{ old('message') }}</textarea>
                    @error('message')<p class="mt-1 text-xs text-accent">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="btn-primary w-full py-2.5 text-sm">Kirim Laporan</button>
            </form>
        </div>
    </main>
</body>
</html>
