@extends('layouts.app')

@section('title', 'Коммерческие зоны')

@section('content')
    <x-page-header title="Коммерческие зоны" subtitle="Площадки для мероприятий и рекламные экраны в секции ТРЦ">
        <x-slot:actions>
            <x-btn variant="primary" :href="route('zones.create')">Добавить зону</x-btn>
        </x-slot:actions>
    </x-page-header>

    @if($zones->isEmpty())
        <x-empty-state title="Зоны не добавлены" description="Создайте первую коммерческую зону." actionLabel="Добавить зону" :actionHref="route('zones.create')" />
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($zones as $zone)
                <x-card class="border-l-4" style="border-left-color: {{ $zone->color ?? '#2C5F8A' }}">
                    <h3 class="text-base font-semibold text-ink">{{ $zone->name }}</h3>
                    <p class="mt-1 text-sm text-ink-muted">
                        Секция: {{ $zone->section ?? '—' }}
                        · экранов в секции: {{ $zone->screens_count }}
                    </p>
                    <p class="mt-2 line-clamp-2 text-xs text-ink-faint">{{ $zone->description ?: 'Описание не заполнено.' }}</p>
                    <a href="{{ route('zones.show', $zone) }}" class="mt-4 inline-block text-sm text-primary-500 hover:underline">
                        Подробнее →
                    </a>
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
