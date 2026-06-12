@extends('layouts.organization')
@section('page-title', 'Обзор')
@section('content')
@php
    $statusMap = ['pending' => 'Ожидает', 'confirmed' => 'Одобрено', 'cancelled' => 'Отклонено'];
@endphp

<div class="space-y-6">
    <section class="rounded-2xl border border-primary-100 bg-gradient-to-r from-primary-50 to-surface p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-primary-700">Личный кабинет арендатора</p>
                <h2 class="mt-1 text-2xl font-semibold text-text-primary">Добро пожаловать, {{ $tenant->company_name }}!</h2>
                <p class="mt-2 text-sm text-text-secondary">Управляйте заявками на рекламный трафик и коммерческие зоны в едином интерфейсе.</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <a href="{{ route('organization.ad-requests.create') }}" class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-primary-hover">
                    Новая заявка на рекламу
                </a>
                <a href="{{ route('organization.event-requests.create') }}" class="inline-flex items-center justify-center rounded-lg border border-input-border bg-surface px-4 py-2.5 text-sm font-medium text-text-primary transition-colors hover:bg-surface-light">
                    Новая заявка на мероприятие
                </a>
            </div>
        </div>
    </section>

    @if($recentAdRequests->count() > 0)
        <section class="overflow-hidden rounded-xl border border-surface-border bg-card shadow-sm">
            <div class="flex items-center justify-between border-b border-surface-border px-6 py-4">
                <h3 class="font-semibold text-text-primary">Последние заявки на рекламу</h3>
                <a href="{{ route('organization.ad-requests.index') }}" class="text-sm font-medium text-accent hover:text-accent-hover">Все заявки</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-surface-muted">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Экран</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Медиафайл</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Период</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Статус</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-border">
                        @foreach($recentAdRequests as $booking)
                            <tr class="hover:bg-surface-muted/70 transition-colors">
                                <td class="px-6 py-4 font-medium text-text-primary">{{ present($booking->screen?->name) }}</td>
                                <td class="px-6 py-4 text-text-secondary">{{ present($booking->media?->file_name) }}</td>
                                <td class="px-6 py-4 text-text-secondary">{{ present_date($booking->start_date, 'd.m.Y') }} — {{ present_date($booking->end_date, 'd.m.Y') }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                        @if($booking->status === 'confirmed') bg-success/20 text-success
                                        @elseif($booking->status === 'pending') bg-warning/20 text-warning
                                        @else bg-danger/20 text-danger @endif">{{ $statusMap[$booking->status] ?? $booking->status }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('organization.ad-requests.show', $booking) }}" class="font-medium text-accent hover:text-accent-hover">Подробнее</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($recentEventRequests->count() > 0)
        <section class="overflow-hidden rounded-xl border border-surface-border bg-card shadow-sm">
            <div class="flex items-center justify-between border-b border-surface-border px-6 py-4">
                <h3 class="font-semibold text-text-primary">Последние заявки на мероприятия</h3>
                <a href="{{ route('organization.event-requests.index') }}" class="text-sm font-medium text-accent hover:text-accent-hover">Все заявки</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-surface-muted">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Мероприятие</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Зона</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Период</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Статус</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-border">
                        @foreach($recentEventRequests as $booking)
                            <tr class="hover:bg-surface-muted/70 transition-colors">
                                <td class="px-6 py-4 font-medium text-text-primary">{{ $booking->event->title ?? '—' }}</td>
                                <td class="px-6 py-4 text-text-secondary">{{ $booking->zone->name ?? '—' }}</td>
                                <td class="px-6 py-4 text-text-secondary">{{ $booking->start_date?->format('d.m.Y') }} — {{ $booking->end_date?->format('d.m.Y') }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                        @if($booking->status === 'confirmed') bg-success/20 text-success
                                        @elseif($booking->status === 'pending') bg-warning/20 text-warning
                                        @else bg-danger/20 text-danger @endif">{{ $statusMap[$booking->status] ?? $booking->status }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('organization.event-requests.show', $booking) }}" class="font-medium text-accent hover:text-accent-hover">Подробнее</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
