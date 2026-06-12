@props(['status' => 'inactive', 'text' => ''])

@php
    $map = [
        'active' => ['bg-green-100 text-green-700', 'bg-green-500'],
        'inactive' => ['bg-gray-100 text-gray-500', 'bg-gray-400'],
        'warning' => ['bg-amber-100 text-amber-700', 'bg-amber-500'],
        'error' => ['bg-red-100 text-red-600', 'bg-red-500'],
    ];
    [$colorClass, $dotClass] = $map[$status] ?? $map['inactive'];
@endphp

<span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $colorClass }}">
    <span class="mr-1.5 h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
    {{ $text }}
</span>
