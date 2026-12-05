@props([
    'title' => 'Masuk',
    'subtitle' => null,
    'badge' => null,
])
@php
    $brandName = config('catalog.store_name', 'Katalog Thrift');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ $brandName }}</title>
    <meta name="theme-color" content="#1C1917">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col items-center justify-center bg-canvas px-4 py-10 text-ink">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2 text-lg font-extrabold tracking-[0.16em] text-ink uppercase">
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-accent" aria-hidden="true"></span>
                <span>{{ $brandName }}</span>
            </a>
            @if($badge)
                <div class="mt-2">
                    <span class="inline-flex rounded-full bg-surface-muted px-3 py-1 text-xs font-bold tracking-wider text-ink-muted uppercase">{{ $badge }}</span>
                </div>
            @endif
        </div>

        <main class="card-surface p-6 sm:p-8">
            <div class="mb-6">
                <h1 class="text-2xl font-extrabold tracking-tight text-ink">{{ $title }}</h1>
                @if($subtitle)
                    <p class="mt-1.5 text-sm text-ink-muted">{{ $subtitle }}</p>
                @endif
            </div>

            @if(session('success'))
                <div role="status" class="mb-4 rounded-lg border border-sage/30 bg-sage-tint/70 px-3.5 py-2.5 text-sm font-medium text-sage">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div role="alert" class="mb-4 rounded-lg border border-accent/30 bg-accent-tint px-3.5 py-2.5 text-sm font-medium text-accent">
                    {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div role="alert" class="mb-4 rounded-lg border border-accent/30 bg-accent-tint px-3.5 py-2.5 text-sm text-accent">
                    <ul class="list-disc space-y-0.5 pl-4">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>

        <p class="mt-6 text-center text-xs text-ink-muted">
            <a href="{{ route('landing') }}" class="font-semibold text-ink hover:text-accent hover:underline">← Kembali ke Beranda</a>
        </p>
    </div>
    @stack('scripts')
</body>
</html>
