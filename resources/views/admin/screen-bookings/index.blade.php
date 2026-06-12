@extends('layouts.admin')
@section('layout-mode', 'system')
@section('page-title', 'Расписание')
@section('title', 'Расписание')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h2 class="text-2xl font-semibold text-[#1E3A5F]">Расписание показов</h2>
        <button type="button" class="rounded-md bg-[#1E3A5F] px-4 py-2 text-sm font-medium text-white hover:bg-[#2C5F8A]">
            Добавить слот
        </button>
    </div>

    <div class="overflow-hidden rounded-lg border border-[#E0E0E0] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse">
                <thead class="bg-[#F1F3F5]">
                    <tr>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Экран</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Плейлист</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Дни недели</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Время начала</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Время окончания</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-right text-xs font-semibold uppercase text-[#475569]">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        @php
                            $days = [];
                            if ($booking->start_date && $booking->end_date) {
                                $period = \Carbon\CarbonPeriod::create($booking->start_date, $booking->end_date);
                                foreach ($period as $date) {
                                    $days[$date->isoWeekday()] = match($date->isoWeekday()) {
                                        1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 7 => 'Вс',
                                        default => ''
                                    };
                                }
                            }
                        @endphp
                        <tr class="odd:bg-white even:bg-[#FAFAFA]">
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $booking->screen->name ?? '—' }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">
                                <a href="{{ route('admin.playlists.show', $booking->screen_id) }}" class="text-[#2C5F8A] hover:text-[#1E3A5F]">
                                    Плейлист {{ $booking->screen->name ?? '' }}
                                </a>
                            </td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse($days as $day)
                                        <span class="rounded-full bg-[#E2E8F0] px-2 py-1 text-xs text-[#334155]">{{ $day }}</span>
                                    @empty
                                        <span class="text-sm text-[#64748B]">—</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">09:00</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">22:00</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-right">
                                <a href="{{ route('admin.screens.edit', $booking->screen_id) }}" class="text-sm font-medium text-[#2C5F8A] hover:text-[#1E3A5F]">Редактировать</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-[#64748B]">Слоты расписания отсутствуют.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($bookings->hasPages())
            <div class="border-t border-[#E0E0E0] px-6 py-4">
                {{ $bookings->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

