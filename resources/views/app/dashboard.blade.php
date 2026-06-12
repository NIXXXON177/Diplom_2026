@extends('layouts.app')

@section('title', 'Обзор')

@section('content')
    <x-page-header
        title="Обзор"
        :subtitle="auth()->user()->isOperator()
            ? 'Сводка по смене и переход к задачам без лишних цифр на экране.'
            : 'Состояние рекламного трафика на сегодня'"
    />

    @if(auth()->user()->isOperator())
        <div class="mb-6 flex flex-col gap-4 rounded-lg border border-surface-border bg-white shadow-sm md:flex-row md:items-stretch">
            <div class="border-b border-surface-border bg-surface-subtle/80 px-5 py-4 md:w-[220px] md:border-b-0 md:border-r md:border-surface-border">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-faint">Дата смены</p>
                <p class="mt-1 font-mono text-lg tabular-nums text-ink">{{ now()->format('d.m.Y') }}</p>
                <p class="mt-3 text-xs leading-relaxed text-ink-muted">
                    Обычный порядок: расписание → плейлисты → при необходимости журнал показов.
                </p>
            </div>
            <div class="flex flex-1 flex-col justify-center gap-3 px-5 py-4">
                <p class="text-sm font-medium text-ink">Куда перейти</p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('schedules.index') }}" class="rounded-md border border-dashed border-surface-border px-3 py-1.5 text-sm text-ink hover:border-primary-400 hover:bg-primary-50 hover:text-primary-700">Расписание</a>
                    <a href="{{ route('playlists.index') }}" class="rounded-md border border-dashed border-surface-border px-3 py-1.5 text-sm text-ink hover:border-primary-400 hover:bg-primary-50 hover:text-primary-700">Плейлисты</a>
                    <a href="{{ route('videos.index') }}" class="rounded-md border border-dashed border-surface-border px-3 py-1.5 text-sm text-ink hover:border-primary-400 hover:bg-primary-50 hover:text-primary-700">Видеоролики</a>
                    <a href="{{ route('logs.index') }}" class="rounded-md border border-dashed border-surface-border px-3 py-1.5 text-sm text-ink hover:border-primary-400 hover:bg-primary-50 hover:text-primary-700">Журнал показов</a>
                    <a href="{{ route('map.index') }}" class="rounded-md border border-dashed border-surface-border px-3 py-1.5 text-sm text-ink hover:border-primary-400 hover:bg-primary-50 hover:text-primary-700">Карта ТРЦ</a>
                </div>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Экранов" :value="$stats['screens']">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5.25h18v11.5H3zM8.25 19.25h7.5"/></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Коммерч. зон" :value="$stats['zones']">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.5 21h15M6 21V6.75L12 3l6 3.75V21"/></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Видеороликов" :value="$stats['videos']">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h18v12H3zM7 6v12M17 6v12"/></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Показов сегодня" :value="$stats['today_shows']">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6l4 2m5-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0"/></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-card class="xl:col-span-2">
            <h2 class="mb-4 text-sm font-semibold text-ink">Ближайшие показы сегодня</h2>
            @if($upcomingSchedules->isEmpty())
                <x-empty-state title="На сегодня нет активных показов" description="Добавьте слоты в расписание." />
            @else
                <x-table>
                    <x-slot:head>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Экран</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Зона</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Плейлист</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Начало</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Окончание</th>
                    </x-slot:head>
                    @foreach($upcomingSchedules as $row)
                        <tr>
                            <td class="px-4 py-3 text-sm text-ink">{{ $row->screen?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-ink">{{ $row->screen?->zone_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-ink">{{ $row->media?->original_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-ink">{{ optional($row->start_date)->format('H:i') ?? '10:00' }}</td>
                            <td class="px-4 py-3 text-sm text-ink">{{ optional($row->end_date)->format('H:i') ?? '22:00' }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>

        <x-card>
            <h2 class="mb-4 text-sm font-semibold text-ink">Последние импорты</h2>
            <div class="space-y-3">
                @forelse($latestImports as $video)
                    <div class="rounded-lg border border-surface-border p-3">
                        <p class="truncate text-sm font-medium text-ink">{{ present($video->original_name ?? $video->file_name) }}</p>
                        <p class="text-xs text-ink-muted">{{ $video->created_at?->diffForHumans() ?? '—' }}</p>
                    </div>
                @empty
                    <p class="text-sm text-ink-muted">Импортов пока нет.</p>
                @endforelse
            </div>
            <a href="{{ route('videos.index') }}" class="mt-4 inline-block text-sm text-primary-500 hover:underline">
                Перейти к видеороликам →
            </a>
        </x-card>
    </div>
@endsection
