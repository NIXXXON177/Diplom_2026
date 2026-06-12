@extends('layouts.app')

@section('title', $screen->name)

@section('content')
    <x-page-header :title="$screen->name" subtitle="Паспорт экрана (только просмотр)">
        <x-slot:actions>
            <x-btn variant="secondary" :href="route('screens.index')">← К списку</x-btn>
            <x-btn variant="primary" :href="route('map.index')">Карта ТРЦ</x-btn>
        </x-slot:actions>
    </x-page-header>

    <p class="mb-4 rounded-lg border border-surface-border bg-surface-subtle px-4 py-3 text-sm text-ink-muted">
        Разрешение и параметры оборудования задаёт <strong>администратор</strong> в админ-панели.
        Оператор использует эти данные для плейлистов и расписания.
    </p>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-card>
            <h2 class="mb-4 text-sm font-semibold text-ink">Основное</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4 border-b border-surface-border pb-2">
                    <dt class="text-ink-muted">Зал (реклама)</dt>
                    <dd class="font-medium text-ink">{{ $screen->zone_name ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-surface-border pb-2">
                    <dt class="text-ink-muted">Расположение</dt>
                    <dd class="text-ink">{{ $screen->location ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-surface-border pb-2">
                    <dt class="text-ink-muted">Этаж</dt>
                    <dd class="text-ink">{{ $screen->floor ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-surface-border pb-2">
                    <dt class="text-ink-muted">Статус</dt>
                    <dd>
                        <x-badge :status="$screen->is_active ? 'active' : 'inactive'" :text="$screen->is_active ? 'Активен' : 'Неактивен'" />
                    </dd>
                </div>
                @if($screen->has_night_version)
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Ночная версия</dt>
                        <dd class="text-ink">Да</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-sm font-semibold text-ink">Технические параметры</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4 rounded-lg bg-surface-subtle px-3 py-2">
                    <dt class="text-ink-muted">Разрешение</dt>
                    <dd class="font-mono font-semibold text-ink">{{ $screen->resolution() }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-surface-border pb-2">
                    <dt class="text-ink-muted">Лимит эфира в сутки</dt>
                    <dd class="text-ink">{{ number_format($screen->daily_ad_capacity_sec ?? 0) }} сек</dd>
                </div>
                @if($screen->map_x !== null && $screen->map_y !== null)
                    <div class="flex justify-between gap-4 border-b border-surface-border pb-2">
                        <dt class="text-ink-muted">На карте</dt>
                        <dd class="font-mono text-xs text-ink">x {{ round($screen->map_x) }}, y {{ round($screen->map_y) }}</dd>
                    </div>
                @else
                    <div class="text-ink-muted italic">Не размещён на интерактивной карте</div>
                @endif
            </dl>
        </x-card>
    </div>

    @if($screen->description)
        <x-card class="mt-6">
            <h2 class="mb-2 text-sm font-semibold text-ink">Описание</h2>
            <p class="text-sm text-ink-muted">{{ $screen->description }}</p>
        </x-card>
    @endif

    <x-card class="mt-6">
        <h2 class="mb-3 text-sm font-semibold text-ink">Быстрые действия</h2>
        <div class="flex flex-wrap gap-2">
            <x-btn variant="secondary" :href="route('playlists.edit', $screen)">Плейлист</x-btn>
            <x-btn variant="secondary" :href="route('schedules.index', ['screen' => $screen->id])">Расписание</x-btn>
        </div>
    </x-card>
@endsection
