@extends('layouts.admin')
@section('page-title', 'Платеж #' . $payment->id)
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-text-primary">Платеж #{{ $payment->id }}</h1>
        <a href="{{ route('admin.payments.index') }}" class="px-4 py-2 border border-surface-border rounded-lg hover:bg-surface-lighter transition-colors">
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
                                <span class="px-2 py-1 bg-warning/10 text-warning rounded text-sm">Ожидание</span>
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
                        <span class="text-text-secondary">Сумма:</span>
                        <span class="font-semibold text-text-primary text-lg">
                            {{ number_format($payment->amount, 0, ',', ' ') }} ₽
                        </span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-surface-border">
                        <span class="text-text-secondary">Тип платежа:</span>
                        <span class="text-text-primary">
                            {{ $payment->payment_type === 'screen_booking' ? 'Оплата за рекламу' : 'Оплата за событие' }}
                        </span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-surface-border">
                        <span class="text-text-secondary">Организация:</span>
                        <span class="text-text-primary">{{ $payment->tenant->company_name ?? 'Неизвестно' }}</span>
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
                        <span class="text-text-secondary">Истекает:</span>
                        <span class="text-text-primary {{ $payment->expires_at->isPast() ? 'text-danger' : '' }}">
                            {{ $payment->expires_at->format('d.m.Y H:i') }}
                        </span>
                    </div>
                    @endif
                </div>
            </div>

            @if($payment->payable)
            <div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Связанная заявка</h2>
                <div class="space-y-2">
                    @if($payment->payment_type === 'screen_booking')
                        <p class="text-text-secondary">Тип: <span class="text-text-primary">Заявка на рекламу</span></p>
                        <p class="text-text-secondary">ID заявки: <span class="text-text-primary">#{{ $payment->payable->id }}</span></p>
                        <p class="text-text-secondary">Экран: <span class="text-text-primary">{{ $payment->payable->screen->name ?? 'Неизвестно' }}</span></p>
                        <p class="text-text-secondary">Период: <span class="text-text-primary">
                            {{ $payment->payable->start_date->format('d.m.Y') }} - {{ $payment->payable->end_date->format('d.m.Y') }}
                        </span></p>
                    @else
                        <p class="text-text-secondary">Тип: <span class="text-text-primary">Заявка на событие</span></p>
                        <p class="text-text-secondary">ID заявки: <span class="text-text-primary">#{{ $payment->payable->id }}</span></p>
                        <p class="text-text-secondary">Событие: <span class="text-text-primary">{{ $payment->payable->event->title ?? 'Неизвестно' }}</span></p>
                        <p class="text-text-secondary">Период: <span class="text-text-primary">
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
            <div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Управление статусом</h2>
                <form method="POST" action="{{ route('admin.payments.update-status', $payment) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Статус</label>
                        <select name="status" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
                            <option value="pending" {{ $payment->status === 'pending' ? 'selected' : '' }}>Ожидание</option>
                            <option value="processing" {{ $payment->status === 'processing' ? 'selected' : '' }}>Обработка</option>
                            <option value="completed" {{ $payment->status === 'completed' ? 'selected' : '' }}>Оплачено</option>
                            <option value="failed" {{ $payment->status === 'failed' ? 'selected' : '' }}>Ошибка</option>
                            <option value="refunded" {{ $payment->status === 'refunded' ? 'selected' : '' }}>Возврат</option>
                        </select>
                    </div>
                    @if($payment->status === 'failed')
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Причина ошибки</label>
                        <textarea name="reason" rows="3" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary" placeholder="Укажите причину ошибки"></textarea>
                    </div>
                    @endif
                    <button type="submit" class="w-full px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors">
                        Обновить статус
                    </button>
                </form>
            </div>

            <div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Быстрые действия</h2>
                <div class="space-y-2">
                    @if($payment->status === 'pending' || $payment->status === 'processing')
                    <form method="POST" action="{{ route('admin.payments.update-status', $payment) }}" class="inline">
                        @csrf
                        <input type="hidden" name="status" value="completed">
                        <button type="submit" class="w-full px-4 py-2 bg-success text-white rounded-lg hover:bg-success-dark transition-colors text-sm">
                            Отметить как оплаченный
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
