@props(['title', 'subtitle' => null])

<div class="mb-6 flex items-start justify-between">
    <div>
        <h1 class="text-xl font-semibold text-ink">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-0.5 text-sm text-ink-muted">{{ $subtitle }}</p>
        @endif
    </div>
    <div class="flex items-center gap-2">{{ $actions ?? $slot }}</div>
</div>
