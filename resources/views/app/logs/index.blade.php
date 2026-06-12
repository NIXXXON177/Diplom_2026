@extends('layouts.app')

@section('title', 'Журнал показов')

@section('content')
    <x-page-header title="Журнал рекламного трафика" subtitle="Фактические показы по экранам (таблица traffic_logs)">
        <x-slot:actions>
            <x-btn variant="secondary" :href="route('logs.export', request()->query())">Экспорт CSV</x-btn>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-5">
        <input type="date" name="from" value="{{ request('from') }}" class="rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
        <input type="date" name="to" value="{{ request('to') }}" class="rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
        <select name="screen" class="rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
            <option value="">Все экраны</option>
            @foreach($screens as $screen)
                <option value="{{ $screen->id }}" @selected((int) request('screen') === $screen->id)>{{ $screen->name }}</option>
            @endforeach
        </select>
        <select name="zone" class="rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
            <option value="">Все зоны</option>
            @foreach($zones as $zone)
                <option value="{{ $zone->id }}" @selected((int) request('zone') === $zone->id)>{{ $zone->name }}</option>
            @endforeach
        </select>
        <x-btn variant="secondary" type="submit">Фильтр</x-btn>
    </form>

    <details class="mb-6 rounded-lg border border-dashed border-surface-border bg-white px-4 py-3">
        <summary class="cursor-pointer text-sm font-medium text-ink">Добавить запись показа вручную</summary>
        <form action="{{ route('logs.store') }}" method="POST" class="mt-4 grid gap-4 md:grid-cols-2">
            @csrf
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-ink-muted">Экран *</label>
                <select name="screen_id" required class="mt-1 w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm">
                    @foreach($screens as $screen)
                        <option value="{{ $screen->id }}">{{ $screen->name }}</option>
                    @endforeach
                </select>
                @error('screen_id')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-ink-muted">Коммерческая зона</label>
                <select name="commercial_zone_id" class="mt-1 w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm">
                    <option value="">—</option>
                    @foreach($zones as $zone)
                        <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-ink-muted">Видеоролик *</label>
                <select name="video_id" required class="mt-1 w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm">
                    @foreach($videos as $vid)
                        <option value="{{ $vid->id }}">{{ $vid->original_name ?? $vid->file_name }}</option>
                    @endforeach
                </select>
                @error('video_id')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-ink-muted">Дата и время показа *</label>
                <input type="datetime-local" name="played_at" required value="{{ now()->format('Y-m-d\\TH:i') }}" class="mt-1 w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm">
                @error('played_at')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-ink-muted">Длительность, сек.</label>
                <input type="number" min="1" name="duration_sec" class="mt-1 w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm" placeholder="15">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-ink-muted">Комментарий</label>
                <textarea name="notes" rows="2" class="mt-1 w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm">{{ old('notes') }}</textarea>
            </div>
            <div class="md:col-span-2">
                <x-btn variant="primary" type="submit">Сохранить в журнал</x-btn>
            </div>
        </form>
    </details>

    <x-table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Дата и время</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Экран</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Зона</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Видеоролик</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Длительность (сек)</th>
        </x-slot:head>
        @forelse($logs as $log)
            <tr class="odd:bg-white even:bg-gray-50/40">
                <td class="px-4 py-3 text-sm text-ink">{{ $log->played_at->format('d.m.Y H:i:s') }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ $log->screen?->name ?? '—' }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ $log->commercialZone?->name ?? $log->screen?->zone_name ?? '—' }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ $log->video?->original_name ?? $log->video?->file_name ?? '—' }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ $log->duration_sec ?? $log->video?->duration_sec ?? '—' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-4 py-8">
                    <x-empty-state title="Записей нет" description="Добавьте показы вручную или они будут фиксироваться при интеграции с аппаратной частью." />
                </td>
            </tr>
        @endforelse
    </x-table>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
