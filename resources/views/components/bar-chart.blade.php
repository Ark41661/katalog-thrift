@props([
    'items' => [],
    'valuePrefix' => '',
    'valueSuffix' => '',
    'barColor' => 'bg-accent',
    'emptyText' => 'Belum ada data untuk ditampilkan pada periode ini.',
    'height' => 160,
])
@php
    $collection = collect($items)->values();
    $maxValue = (float) ($collection->max('value') ?: 0);
    $safeMax = $maxValue > 0 ? $maxValue : 1;
@endphp

@if($collection->isEmpty())
    <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border-strong bg-canvas/70 px-4 py-10 text-center">
        <p class="text-sm font-semibold text-ink-muted">{{ $emptyText }}</p>
    </div>
@else
    <div class="space-y-3">
        <div class="flex items-center justify-between text-xs text-ink-muted tabular-nums">
            <span>Puncak: <strong class="font-bold text-ink">{{ $valuePrefix }}{{ number_format($maxValue, 0, ',', '.') }}{{ $valueSuffix }}</strong></span>
            <span>{{ $collection->count() }} titik data</span>
        </div>

        <div class="overflow-x-auto pb-1">
            <div class="flex min-w-[280px] items-end gap-2 border-b border-border pt-4" style="height: {{ (int) $height + 28 }}px;">
                @foreach($collection as $point)
                    @php
                        $val = (float) ($point['value'] ?? 0);
                        $pct = $val > 0 ? max(6, round(($val / $safeMax) * 100)) : 2;
                        $formatted = $valuePrefix . number_format($val, 0, ',', '.') . $valueSuffix;
                        $label = $point['label'] ?? '';
                    @endphp
                    <div class="group flex h-full min-w-[32px] flex-1 flex-col items-center justify-end gap-1.5">
                        <span class="hidden text-[10px] font-bold text-ink-muted tabular-nums group-hover:block sm:block truncate max-w-full" title="{{ $label }}: {{ $formatted }}">
                            {{ $val > 0 ? number_format($val, 0, ',', '.') : '0' }}
                        </span>
                        <div class="flex w-full flex-1 items-end">
                            <div
                                class="w-full rounded-t-md transition-opacity duration-150 group-hover:opacity-85 {{ $val > 0 ? $barColor : 'bg-surface-muted' }}"
                                style="height: {{ $pct }}%;"
                                title="{{ $label }}: {{ $formatted }}"
                                role="img"
                                aria-label="{{ $label }}: {{ $formatted }}"
                            ></div>
                        </div>
                        <span class="w-full truncate text-center text-[10px] font-medium text-ink-muted" title="{{ $label }}">
                            {{ $label }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
