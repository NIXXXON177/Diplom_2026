@props(['class' => ''])

<div {{ $attributes->merge(['class' => "rounded-xl border border-surface-border bg-white p-5 shadow-sm {$class}"]) }}>
    {{ $slot }}
</div>
