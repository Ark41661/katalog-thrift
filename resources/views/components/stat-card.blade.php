@props([
    'label',
    'value',
    'hint' => null,
    'tone' => 'neutral',
])
@php
    $toneMap = [
        'neutral' => ['border' => 'border-l-charcoal', 'value' => 'text-ink'],
        'accent'  => ['border' => 'border-l-accent',   'value' => 'text-accent'],
        'sage'    => ['border' => 'border-l-sage',     'value' => 'text-sage'],
        'amber'   => ['border' => 'border-l-amber',    'value' => 'text-amber'],
        'cobalt'  => ['border' => 'border-l-cobalt',   'value' => 'text-cobalt'],
    ];
    $style = $toneMap[$tone] ?? $toneMap['neutral'];
@endphp
<div class="card-surface border-l-4 p-4 sm:p-5 {{ $style['border'] }}">
    <p class="text-xs font-bold tracking-wider text-ink-muted uppercase">{{ $label }}</p>
    <p class="mt-2 text-2xl font-extrabold tracking-tight tabular-nums sm:text-3xl {{ $style['value'] }}">{{ $value }}</p>
    @if($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ $hint }}</p>
    @endif
</div>
