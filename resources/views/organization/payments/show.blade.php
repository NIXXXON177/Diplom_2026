@extends('layouts.organization')
@section('page-title', 'Платеж #' . $payment->id)
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-text-primary">Платеж #{{ $payment->id }}</h1>
        <a href="{{ route('organization.payments.index') }}" class="px-4 py-2 border border-surface-border rounded-lg hover:bg-surface-lighter transition-colors">
            Назад к списку
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Информация о платеже</h2>
                <div class="space-y-4">
                    <div class="flex justify-between items-center py-2 border-b border-surface-border">
                        <span class="text-text-secondary">Статус:</span>
                        <span>
                            @if($payment->status === 'completed')
                                <span class="px-2 py-1 bg-success/10 text-success rounded text-sm">Оплачено</span>
                            @elseif($payment->status === 'pending')
                                <span class="px-2 py-1 bg-warning/10 text-warning rounded text-sm">Ожидание оплаты</span>
                            @elseif($payment->status === 'processing')
                                <span class="px-2 py-1 bg-info/10 text-info rounded text-sm">Обработка</span>
                            @elseif($payment->status === 'failed')
                                <span class="px-2 py-1 bg-danger/10 text-danger rounded text-sm">Ошибка</span>
                            @else
                                <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded text-sm">{{ $payment->status }}</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-surface-border">
                        <span class="text-text-secondary">Сумма к оплате:</span>
                        <span class="font-semibold text-text-primary text-2xl">
                            {{ number_format($payment->amount, 0, ',', ' ') }} ₽
                        </span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-surface-border">
                        <span class="text-text-secondary">Тип платежа:</span>
                        <span class="text-text-primary">
                            {{ $payment->payment_type === 'screen_booking' ? 'Оплата за размещение рекламы' : 'Оплата за аренду зоны для события' }}
                        </span>
                    </div>
                    @if($payment->transaction_id)
                    <div class="flex justify-between items-center py-2 border-b border-surface-border">
                        <span class="text-text-secondary">ID транзакции:</span>
                        <span class="text-text-primary font-mono text-sm">{{ $payment->transaction_id }}</span>
                    </div>
                    @endif
                    @if($payment->payment_method)
                    <div class="flex justify-between items-center py-2 border-b border-surface-border">
                        <span class="text-text-secondary">Способ оплаты:</span>
                        <span class="text-text-primary">
                            {{ $payment->payment_method === 'card' ? 'Банковская карта' : 
                               ($payment->payment_method === 'bank_transfer' ? 'Банковский перевод' : 'Другое') }}
                        </span>
                    </div>
                    @endif
                    <div class="flex justify-between items-center py-2 border-b border-surface-border">
                        <span class="text-text-secondary">Создан:</span>
                        <span class="text-text-primary">{{ $payment->created_at->format('d.m.Y H:i') }}</span>
                    </div>
                    @if($payment->paid_at)
                    <div class="flex justify-between items-center py-2 border-b border-surface-border">
                        <span class="text-text-secondary">Оплачен:</span>
                        <span class="text-text-primary">{{ $payment->paid_at->format('d.m.Y H:i') }}</span>
                    </div>
                    @endif
                    @if($payment->expires_at)
                    <div class="flex justify-between items-center py-2">
                        <span class="text-text-secondary">Срок оплаты:</span>
                        <span class="text-text-primary font-semibold {{ $payment->expires_at->isPast() ? 'text-danger' : '' }}">
                            {{ $payment->expires_at->format('d.m.Y H:i') }}
                            @if($payment->expires_at->isPast())
                                <span class="text-xs">(просрочен)</span>
                            @endif
                        </span>
                    </div>
                    @endif
                </div>
            </div>

            @if($payment->payable)
            <div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Информация о заявке</h2>
                <div class="space-y-2">
                    @if($payment->payment_type === 'screen_booking')
                        <p class="text-text-secondary">Тип: <span class="text-text-primary">Заявка на размещение рекламы</span></p>
                        <p class="text-text-secondary">ID заявки: <span class="text-text-primary">#{{ $payment->payable->id }}</span></p>
                        <p class="text-text-secondary">Экран: <span class="text-text-primary">{{ $payment->payable->screen->name ?? 'Неизвестно' }}</span></p>
                        <p class="text-text-secondary">Период размещения: <span class="text-text-primary">
                            {{ $payment->payable->start_date->format('d.m.Y') }} - {{ $payment->payable->end_date->format('d.m.Y') }}
                        </span></p>
                    @else
                        <p class="text-text-secondary">Тип: <span class="text-text-primary">Заявка на аренду зоны</span></p>
                        <p class="text-text-secondary">ID заявки: <span class="text-text-primary">#{{ $payment->payable->id }}</span></p>
                        <p class="text-text-secondary">Событие: <span class="text-text-primary">{{ $payment->payable->event->title ?? 'Неизвестно' }}</span></p>
                        <p class="text-text-secondary">Период аренды: <span class="text-text-primary">
                            {{ $payment->payable->start_date->format('d.m.Y') }} - {{ $payment->payable->end_date->format('d.m.Y') }}
                        </span></p>
                    @endif
                </div>
            </div>
            @endif

            @if($payment->description)
            <div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Описание</h2>
                <p class="text-text-primary whitespace-pre-line">{{ $payment->description }}</p>
            </div>
            @endif
        </div>

        <div class="space-y-6">
            @if($payment->status === 'pending' || $payment->status === 'processing')
            <div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Оплата</h2>
                
                <form method="POST" action="{{ route('organization.payments.process', $payment) }}" class="space-y-4 mb-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Способ оплаты</label>
                        <select name="payment_method" required class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
                            <option value="">Выберите способ</option>
                            <option value="card">Банковская карта</option>
                            <option value="bank_transfer">Банковский перевод</option>
                            <option value="other">Другое</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors">
                        Отправить на оплату
                    </button>
                </form>

                <form method="POST" action="{{ route('organization.payments.simulate', $payment) }}" class="space-y-4">
                    @csrf
                    <div class="text-xs text-text-secondary mb-2 p-3 bg-info/10 rounded-lg">
                        <strong>Для демонстрации:</strong> Нажмите кнопку ниже, чтобы симулировать успешную оплату.
                    </div>
                    <button type="submit" class="w-full px-4 py-2 bg-success text-white rounded-lg hover:bg-success-dark transition-colors">
                        Симулировать оплату
                    </button>
                </form>
            </div>
            @endif

            @if($payment->status === 'completed')
            <div class="bg-card rounded-xl border border-success p-6">
                <div class="text-center">
                    <svg class="w-16 h-16 text-success mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h3 class="text-lg font-semibold text-success mb-2">Платеж успешно оплачен</h3>
                    <p class="text-sm text-text-secondary">
                        Дата оплаты: {{ $payment->paid_at->format('d.m.Y H:i') }}
                    </p>
                </div>
            </div>
            @endif

            @if($payment->status === 'failed')
            <div class="bg-card rounded-xl border border-danger p-6">
                <div class="text-center">
                    <svg class="w-16 h-16 text-danger mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h3 class="text-lg font-semibold text-danger mb-2">Ошибка оплаты</h3>
                    @if($payment->description)
                    <p class="text-sm text-text-secondary mt-2">
                        {{ $payment->description }}
                    </p>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
