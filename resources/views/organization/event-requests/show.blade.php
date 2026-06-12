@extends('layouts.organization')
@section('page-title', 'Заявка на мероприятие')
@section('content')
<div class="max-w-4xl">
    <a href="{{ route('organization.event-requests.index') }}" class="inline-flex items-center text-sm text-text-secondary hover:text-text-primary mb-6">
        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Назад к списку
    </a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-card rounded-xl p-6">
                <h3 class="text-lg font-semibold text-text-primary mb-4">Информация о мероприятии</h3>
                <dl class="space-y-4">
                    <div>
                        <dt class="text-sm text-text-secondary">Название</dt>
                        <dd class="font-medium text-text-primary text-lg">{{ $zoneBooking->event->title ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-text-secondary">Описание</dt>
                        <dd class="text-text-primary">{{ $zoneBooking->event->description ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-card rounded-xl p-6">
                <h3 class="text-lg font-semibold text-text-primary mb-4">Детали бронирования</h3>
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-sm text-text-secondary">Зона</dt>
                        <dd class="font-medium text-text-primary">{{ $zoneBooking->zone->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-text-secondary">Этаж / Площадь</dt>
                        <dd class="font-medium text-text-primary">{{ $zoneBooking->zone->floor ?? '—' }} эт., {{ $zoneBooking->zone->area_sqm ?? '—' }} м²</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-text-secondary">Дата начала</dt>
                        <dd class="font-medium text-text-primary">{{ $zoneBooking->start_date?->format('d.m.Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-text-secondary">Дата окончания</dt>
                        <dd class="font-medium text-text-primary">{{ $zoneBooking->end_date?->format('d.m.Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-text-secondary">Стоимость</dt>
                        <dd class="font-medium text-text-primary">{{ number_format($zoneBooking->total_price ?? 0, 0, ',', ' ') }} ₽</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-text-secondary">Ожидаемое кол-во посетителей</dt>
                        <dd class="font-medium text-text-primary">{{ $zoneBooking->event->expected_visitors ?? '—' }}</dd>
                    </div>
                    @if($zoneBooking->notes)
                    <div class="md:col-span-2">
                        <dt class="text-sm text-text-secondary">Дополнительные пожелания</dt>
                        <dd class="font-medium text-text-primary">{{ $zoneBooking->notes }}</dd>
                    </div>
                    @endif
                </dl>
            </div>
        </div>

        <div class="space-y-4">
            <div class="bg-card rounded-xl p-6">
                <h4 class="font-semibold text-text-primary mb-4">Статус заявки</h4>
                @php
                    $rawStatus = trim((string)($zoneBooking->status ?? '—'));
                    $statusMap = ['pending' => 'Ожидает рассмотрения', 'confirmed' => 'Одобрено', 'cancelled' => 'Отклонено'];
                    $statusLabel = $statusMap[$rawStatus] ?? $rawStatus;
                @endphp
                <span class="inline-flex rounded-full px-3 py-1.5 text-sm font-medium
                    @if($rawStatus === 'confirmed') bg-success/20 text-success
                    @elseif($rawStatus === 'pending') bg-warning/20 text-warning
                    @else bg-danger/20 text-danger @endif">{{ $statusLabel }}</span>

                @if($zoneBooking->rejection_reason)
                <div class="mt-4 p-3 bg-danger/10 border border-danger/30 rounded-lg">
                    <p class="text-sm font-medium text-danger mb-1">Причина отклонения:</p>
                    <p class="text-sm text-danger">{{ $zoneBooking->rejection_reason }}</p>
                </div>
                @endif
            </div>

            <div class="bg-card rounded-xl p-6">
                <h4 class="font-semibold text-text-primary mb-3">Дата подачи</h4>
                <p class="text-sm text-text-secondary">{{ $zoneBooking->created_at?->format('d.m.Y H:i') }}</p>
            </div>

            @php
                $activePayment = $zoneBooking->payments()->where('status', '!=', 'failed')->latest()->first();
            @endphp
            @if($activePayment)
            <div class="bg-card rounded-xl p-6 border border-primary/30">
                <h4 class="font-semibold text-text-primary mb-3">Платеж</h4>
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-text-secondary">Сумма:</span>
                        <span class="font-semibold text-text-primary">{{ number_format($activePayment->amount, 0, ',', ' ') }} ₽</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-text-secondary">Статус:</span>
                        @if($activePayment->status === 'completed')
                            <span class="px-2 py-1 bg-success/10 text-success rounded text-xs">Оплачено</span>
                        @elseif($activePayment->status === 'pending')
                            <span class="px-2 py-1 bg-warning/10 text-warning rounded text-xs">Ожидание</span>
                        @elseif($activePayment->status === 'processing')
                            <span class="px-2 py-1 bg-info/10 text-info rounded text-xs">Обработка</span>
                        @else
                            <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded text-xs">{{ $activePayment->status }}</span>
                        @endif
                    </div>
                    <a href="{{ route('organization.payments.show', $activePayment) }}" class="block w-full mt-4 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors text-center text-sm font-medium">
                        @if($activePayment->status === 'pending' || $activePayment->status === 'processing')
                            Перейти к оплате
                        @else
                            Посмотреть платеж
                        @endif
                    </a>
                </div>
            </div>
            @elseif($zoneBooking->status === 'confirmed' || $rawStatus === 'confirmed')
            <div class="bg-card rounded-xl p-6 border border-warning/30">
                <h4 class="font-semibold text-text-primary mb-3">Платеж</h4>
                <p class="text-sm text-text-secondary mb-4">Платеж еще не создан. Администратор создаст его в ближайшее время.</p>
                <a href="{{ route('organization.payments.index') }}" class="block w-full px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors text-center text-sm font-medium">
                    Все платежи
                </a>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
