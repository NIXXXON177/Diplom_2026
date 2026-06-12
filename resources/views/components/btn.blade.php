@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
    'size' => 'md',
])

@php
    $base = 'inline-flex items-center justify-center rounded-lg text-sm font-medium transition-colors';
    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2',
    ];
    $variants = [
        'primary' => 'bg-primary-500 text-white hover:bg-primary-700',
        'secondary' => 'border border-primary-500 bg-white text-primary-500 hover:bg-primary-50',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'ghost' => 'text-ink-muted hover:bg-surface-subtle hover:text-ink',
    ];
    $classes = trim($base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']));
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
