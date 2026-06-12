@extends('layouts.admin')
@section('page-title', 'Отчет по заявкам')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-text-primary">Отчет по заявкам</h1>
        <div class="flex gap-3">
            <form method="GET" action="{{ route('admin.reports.export') }}" class="inline">
                <input type="hidden" name="type" value="bookings">
                <input type="hidden" name="format" value="csv">
                <input type="hidden" name="start_date" value="{{ $startDate }}">
                <input type="hidden" name="end_date" value="{{ $endDate }}">
                @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors">
                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    CSV
                </button>
            </form>
            <form method="GET" action="{{ route('admin.reports.export') }}" class="inline">
                <input type="hidden" name="type" value="bookings">
                <input type="hidden" name="format" value="pdf">
                <input type="hidden" name="start_date" value="{{ $startDate }}">
                <input type="hidden" name="end_date" value="{{ $endDate }}">
                @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <button type="submit" class="px-4 py-2 bg-danger text-white rounded-lg hover:bg-danger/80 transition-colors">
                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    PDF
                </button>
            </form>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.reports.bookings') }}" class="bg-card rounded-xl border border-surface-border p-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Дата начала</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Дата окончания</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Статус</label>
                <select name="status" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
                    <option value="">Все</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Ожидание</option>
                    <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Подтверждено</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Отклонено</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors">
                    Применить
                </button>
            </div>
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-card rounded-xl border border-surface-border p-4">
            <div class="text-sm text-text-secondary mb-1">Заявки на рекламу</div>
            <div class="text-2xl font-bold text-text-primary">{{ $summary['screen_bookings_count'] ?? 0 }}</div>
        </div>
        <div class="bg-card rounded-xl border border-surface-border p-4">
            <div class="text-sm text-text-secondary mb-1">Заявки на события</div>
            <div class="text-2xl font-bold text-text-primary">{{ $summary['zone_bookings_count'] ?? 0 }}</div>
        </div>
        <div class="bg-card rounded-xl border border-surface-border p-4">
            <div class="text-sm text-text-secondary mb-1">Выручка с рекламы</div>
            <div class="text-2xl font-bold text-text-primary">
                {{ number_format($summary['screen_bookings_revenue'] ?? 0, 0, ',', ' ') }} ₽
            </div>
        </div>
        <div class="bg-card rounded-xl border border-surface-border p-4">
            <div class="text-sm text-text-secondary mb-1">Общая выручка</div>
            <div class="text-2xl font-bold text-text-primary">
                {{ number_format($summary['total_revenue'] ?? 0, 0, ',', ' ') }} ₽
            </div>
        </div>
    </div>

    <div class="bg-card rounded-xl border border-surface-border p-6">
        <h2 class="text-lg font-semibold text-text-primary mb-4">Заявки на рекламу</h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-surface-border">
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">ID</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Экран</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Организация</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Период</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Статус</th>
                        <th class="text-right py-3 px-4 text-sm font-semibold text-text-secondary">Стоимость</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($screenBookings as $booking)
                    <tr class="border-b border-surface-border hover:bg-surface-lighter">
                        <td class="py-3 px-4 text-text-primary">#{{ $booking->id }}</td>
                        <td class="py-3 px-4 text-text-primary">{{ $booking->screen->name ?? 'Неизвестно' }}</td>
                        <td class="py-3 px-4 text-text-primary">{{ $booking->tenant->name ?? 'Неизвестно' }}</td>
                        <td class="py-3 px-4 text-text-primary">
                            {{ $booking->start_date->format('d.m.Y') }} - {{ $booking->end_date->format('d.m.Y') }}
                        </td>
                        <td class="py-3 px-4">
                            @if($booking->status === 'confirmed')
                                <span class="px-2 py-1 bg-success/10 text-success rounded text-xs">Подтверждено</span>
                            @elseif($booking->status === 'pending')
                                <span class="px-2 py-1 bg-warning/10 text-warning rounded text-xs">Ожидание</span>
                            @else
                                <span class="px-2 py-1 bg-danger/10 text-danger rounded text-xs">Отклонено</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right font-semibold text-text-primary">
                            {{ number_format($booking->total_price, 0, ',', ' ') }} ₽
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-8 text-text-secondary">Нет данных</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-card rounded-xl border border-surface-border p-6">
        <h2 class="text-lg font-semibold text-text-primary mb-4">Заявки на события</h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-surface-border">
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">ID</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Событие</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Организация</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Период</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Статус</th>
                        <th class="text-right py-3 px-4 text-sm font-semibold text-text-secondary">Стоимость</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($zoneBookings as $booking)
                    <tr class="border-b border-surface-border hover:bg-surface-lighter">
                        <td class="py-3 px-4 text-text-primary">#{{ $booking->id }}</td>
                        <td class="py-3 px-4 text-text-primary">{{ $booking->event->title ?? 'Неизвестно' }}</td>
                        <td class="py-3 px-4 text-text-primary">{{ $booking->tenant->name ?? 'Неизвестно' }}</td>
                        <td class="py-3 px-4 text-text-primary">
                            {{ $booking->start_date->format('d.m.Y') }} - {{ $booking->end_date->format('d.m.Y') }}
                        </td>
                        <td class="py-3 px-4">
                            @if($booking->status === 'confirmed')
                                <span class="px-2 py-1 bg-success/10 text-success rounded text-xs">Подтверждено</span>
                            @elseif($booking->status === 'pending')
                                <span class="px-2 py-1 bg-warning/10 text-warning rounded text-xs">Ожидание</span>
                            @else
                                <span class="px-2 py-1 bg-danger/10 text-danger rounded text-xs">Отклонено</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right font-semibold text-text-primary">
                            {{ number_format($booking->total_price, 0, ',', ' ') }} ₽
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-8 text-text-secondary">Нет данных</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
