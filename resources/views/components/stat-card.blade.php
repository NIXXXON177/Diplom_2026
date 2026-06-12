@props(['label', 'value', 'icon' => null])

<x-card>
    <div class="flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-ink-faint">{{ $label }}</p>
            <p class="mt-1 text-2xl font-semibold text-ink">{{ $value }}</p>
        </div>
        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-50 text-primary-500">
            {{ $icon }}
        </div>
    </div>
</x-card>
