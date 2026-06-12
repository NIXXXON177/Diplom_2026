@extends('layouts.admin')
@section('layout-mode', 'system')
@section('page-title', 'Журнал показов')
@section('title', 'Журнал показов')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h2 class="text-2xl font-semibold text-[#1E3A5F]">Журнал показов</h2>
        <a href="{{ route('admin.activity-log.export', request()->query()) }}" class="rounded-md bg-[#1E3A5F] px-4 py-2 text-sm font-medium text-white hover:bg-[#2C5F8A]">
            Экспорт CSV
        </a>
    </div>

    <div class="rounded-lg border border-[#E0E0E0] bg-white p-6 shadow-sm">
        <form method="GET" action="{{ route('admin.activity-log.index') }}" class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div>
                <label class="mb-2 block text-sm font-medium text-[#334155]">Экран</label>
                <select name="screen_id" class="w-full rounded-md border border-[#D1D5DB] bg-white px-3 py-2 text-sm text-[#334155] focus:border-[#2C5F8A] focus:outline-none">
                    <option value="">Все экраны</option>
                    @foreach($screens as $screen)
                        <option value="{{ $screen->id }}" {{ request('screen_id') == $screen->id ? 'selected' : '' }}>{{ $screen->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-[#334155]">Дата от</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-md border border-[#D1D5DB] bg-white px-3 py-2 text-sm text-[#334155] focus:border-[#2C5F8A] focus:outline-none">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-[#334155]">Дата до</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full rounded-md border border-[#D1D5DB] bg-white px-3 py-2 text-sm text-[#334155] focus:border-[#2C5F8A] focus:outline-none">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-md bg-[#1E3A5F] px-4 py-2 text-sm font-medium text-white hover:bg-[#2C5F8A]">Применить</button>
                <a href="{{ route('admin.activity-log.index') }}" class="rounded-md border border-[#CBD5E1] px-4 py-2 text-sm font-medium text-[#475569] hover:bg-[#F8FAFC]">Сбросить</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse">
                <thead class="bg-[#F1F3F5]">
                    <tr>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Дата/Время</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Экран</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Зона</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Ролик</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Длительность показа</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activities as $activity)
                        @php($booking = $activity->subject)
                        <tr class="odd:bg-white even:bg-[#FAFAFA]">
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $activity->created_at->format('d.m.Y H:i') }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $booking?->screen?->name ?? '—' }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $booking?->screen?->zone_name ?? '—' }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $booking?->media?->original_name ?? $booking?->media?->file_name ?? '—' }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $booking?->media?->duration_sec ? $booking->media->duration_sec . ' сек' : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-[#64748B]">Нет записей по выбранным фильтрам.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($activities->hasPages())
            <div class="border-t border-[#E0E0E0] px-6 py-4">
                {{ $activities->links() }}
            </div>
        @endif
    </div>
</div>
@endsection


