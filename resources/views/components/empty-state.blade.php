@props([
    'title' => 'Belum ada data',
    'description' => null,
    'icon' => null,
])
<div class="card-surface flex flex-col items-center justify-center px-6 py-14 text-center">
    @if($icon)
        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-surface-muted text-xl" aria-hidden="true">{{ $icon }}</div>
    @endif
    <h3 class="text-lg font-bold text-ink">{{ $title }}</h3>
    @if($description)
        <p class="mt-1.5 max-w-md text-sm text-ink-muted">{{ $description }}</p>
    @endif
    @if(trim($slot) !== '')
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
