@extends('layouts.app')

@section('title', 'Расписание')

@php($dayLabels = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'])

@section('content')
    <x-page-header title="Расписание показов" subtitle="Привязка плейлиста к экрану по дням недели и времени">
        <x-slot:actions>
            <x-btn variant="primary" :href="route('schedules.create')">Добавить слот</x-btn>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="mb-4 flex gap-3">
        <select name="screen" class="rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
            <option value="">Все экраны</option>
            @foreach($allScreens as $screen)
                <option value="{{ $screen->id }}" @selected($screenId === $screen->id)>{{ $screen->name }}</option>
            @endforeach
        </select>
        <x-btn variant="secondary" type="submit">Применить</x-btn>
    </form>

    <x-table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Экран</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Зона</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Плейлист</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Дни недели</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Время</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Действия</th>
        </x-slot:head>
        @forelse($schedules as $schedule)
            @php($warn = !$screensWithSlotsToday->contains($schedule->screen_id))
            <tr class="{{ $warn ? 'bg-amber-50' : '' }}">
                <td class="px-4 py-3 text-sm text-ink">{{ $schedule->screen?->name ?? '—' }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ $schedule->screen?->zone_name ?? '—' }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ $schedule->playlist?->title ?? '—' }}</td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-1">
                        @foreach($dayLabels as $index => $day)
                            @php($active = collect($schedule->days_of_week ?? [])->contains($index + 1))
                            <span class="{{ $active ? 'bg-primary-50 text-primary-600' : 'bg-gray-100 text-gray-400' }} rounded px-1.5 py-0.5 text-[11px]">{{ $day }}</span>
                        @endforeach
                    </div>
                </td>
                <td class="px-4 py-3 whitespace-nowrap text-sm text-ink">
                    {{ \Illuminate\Support\Str::substr((string) $schedule->time_start, 0, 5) }}
                    –
                    {{ \Illuminate\Support\Str::substr((string) $schedule->time_end, 0, 5) }}
                    @unless($schedule->is_active)
                        <span class="ml-2 text-xs text-danger">выкл.</span>
                    @endunless
                </td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-2">
                        <x-btn variant="ghost" size="sm" :href="route('schedules.edit', $schedule)">Изменить</x-btn>
                        <form action="{{ route('schedules.destroy', $schedule) }}" method="POST" onsubmit="return confirm('Удалить слот?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-danger hover:underline">Удалить</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-4 py-8">
                    <x-empty-state title="Слоты не добавлены" description="Задайте расписание по дням недели для плейлистов экранов." actionLabel="Добавить слот" :actionHref="route('schedules.create')" />
                </td>
            </tr>
        @endforelse
    </x-table>

    <div class="mt-4">{{ $schedules->links() }}</div>
@endsection
