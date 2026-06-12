@extends('layouts.app')

@section('title', $zone->name)

@section('content')
    <x-page-header :title="$zone->name" subtitle="Коммерческая зона ТРЦ">
        <x-slot:actions>
            <x-btn variant="secondary" :href="route('zones.index')">← К каталогу</x-btn>
            <x-btn variant="primary" :href="route('map.index')">Карта ТРЦ</x-btn>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-card>
            <h2 class="mb-4 text-sm font-semibold text-ink">Параметры площадки</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4 border-b border-surface-border pb-2">
                    <dt class="text-ink-muted">Секция ТРЦ</dt>
                    <dd class="font-medium text-ink">{{ $zone->section ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-surface-border pb-2">
                    <dt class="text-ink-muted">Этаж</dt>
                    <dd class="text-ink">{{ $zone->floor ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-surface-border pb-2">
                    <dt class="text-ink-muted">Площадь</dt>
                    <dd class="text-ink">{{ $zone->area_sqm ? number_format($zone->area_sqm, 2).' м²' : '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-surface-border pb-2">
                    <dt class="text-ink-muted">Тариф</dt>
                    <dd class="text-ink">{{ $zone->price_per_day ? number_format($zone->price_per_day, 0, ',', ' ').' ₽/сутки' : '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-ink-muted">Статус</dt>
                    <dd>
                        <x-badge :status="$zone->is_active ? 'active' : 'inactive'" :text="$zone->is_active ? 'Активна' : 'Неактивна'" />
                    </dd>
                </div>
            </dl>
            @if($zone->description)
                <p class="mt-4 text-sm text-ink-muted">{{ $zone->description }}</p>
            @endif
        </x-card>

        <x-card>
            <h2 class="mb-2 text-sm font-semibold text-ink">Рекламные экраны в секции</h2>
            <p class="mb-4 text-sm text-ink-muted">
                В зале «{{ present($zone->section) }}» в каталоге: <strong>{{ $zone->screens_count ?? 0 }}</strong> экран(ов).
                Это не площадь на схеме карты, а носители рекламы той же секции ТРЦ.
            </p>
            @if($screensInSection->isEmpty())
                <p class="text-sm italic text-ink-faint">В этой секции экраны не заведены.</p>
            @else
                <ul class="max-h-64 space-y-2 overflow-y-auto">
                    @foreach($screensInSection as $screen)
                        <li class="flex items-center justify-between rounded-md border border-surface-border px-3 py-2 text-sm">
                            <span class="text-ink">{{ $screen->name }}</span>
                            <a href="{{ route('screens.show', $screen) }}" class="text-primary-500 hover:underline">Просмотр</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
@endsection
