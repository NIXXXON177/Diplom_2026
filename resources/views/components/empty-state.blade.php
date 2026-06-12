@props([
    'icon' => 'empty',
    'title' => 'Нет данных',
    'description' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

<x-card class="text-center">
    <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-surface-subtle text-gray-300">
        @if($icon === 'monitor')
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5.25h18v11.5H3zM8.25 19.25h7.5"/></svg>
        @elseif($icon === 'film')
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h18v12H3zM7 6v12M17 6v12"/></svg>
        @else
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.5 6.75h15v10.5h-15z"/></svg>
        @endif
    </div>
    <h3 class="text-sm font-semibold text-ink">{{ $title }}</h3>
    @if($description)
        <p class="mt-1 text-sm text-ink-muted">{{ $description }}</p>
    @endif
    @if($actionLabel && $actionHref)
        <div class="mt-4">
            <x-btn variant="secondary" :href="$actionHref">{{ $actionLabel }}</x-btn>
        </div>
    @endif
</x-card>
