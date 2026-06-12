@extends('layouts.admin')
@section('layout-mode', 'system')
@section('page-title', 'Коммерческие зоны')
@section('title', 'Коммерческие зоны')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h2 class="text-2xl font-semibold text-[#1E3A5F]">Коммерческие зоны</h2>
        <button type="button" class="rounded-md bg-[#1E3A5F] px-4 py-2 text-sm font-medium text-white hover:bg-[#2C5F8A]">
            Добавить зону
        </button>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($zones as $zone)
            <article class="rounded-lg border border-[#E0E0E0] bg-white p-5 shadow-sm">
                <h3 class="text-base font-semibold text-[#1E3A5F]">{{ $zone->name }}</h3>
                <p class="mt-3 text-sm text-[#475569]">Экранов в зоне: {{ $zone->screens_count }}</p>
                <p class="mt-1 text-sm text-[#475569]">Бронирований: {{ $zone->bookings_count }}</p>
                <p class="mt-3 text-sm text-[#64748B]">{{ $zone->description ?: 'Описание зоны не заполнено.' }}</p>
            </article>
        @empty
            <div class="col-span-full rounded-lg border border-[#E0E0E0] bg-white p-8 text-center text-sm text-[#64748B]">
                Активные коммерческие зоны не найдены.
            </div>
        @endforelse
    </div>

    <div class="overflow-hidden rounded-lg border border-[#E0E0E0] bg-white shadow-sm">
        <div class="border-b border-[#E0E0E0] px-5 py-4">
            <h3 class="text-base font-semibold text-[#1E3A5F]">Последние бронирования зон</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse">
                <thead class="bg-[#F1F3F5]">
                    <tr>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Зона</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Арендатор</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Период</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Статус</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        @php
                            $status = $booking->status ?? 'pending';
                            $statusMap = ['pending' => 'Ожидает', 'confirmed' => 'Подтверждено', 'cancelled' => 'Отменено'];
                        @endphp
                        <tr class="odd:bg-white even:bg-[#FAFAFA]">
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $booking->zone->name ?? '—' }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $booking->tenant->company_name ?? '—' }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $booking->start_date?->format('d.m.Y') }} — {{ $booking->end_date?->format('d.m.Y') }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium {{ $status === 'confirmed' ? 'bg-[#DCFCE7] text-[#166534]' : ($status === 'cancelled' ? 'bg-[#E5E7EB] text-[#4B5563]' : 'bg-[#FEF3C7] text-[#92400E]') }}">
                                    {{ $statusMap[$status] ?? $status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-sm text-[#64748B]">Нет бронирований</td>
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

