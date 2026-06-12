@extends('layouts.admin')
@section('page-title', 'Платежи')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-text-primary">Платежи</h1>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-card rounded-xl border border-surface-border p-4">
            <div class="text-sm text-text-secondary mb-1">Всего платежей</div>
            <div class="text-2xl font-bold text-text-primary">{{ $stats['total'] ?? 0 }}</div>
        </div>
        <div class="bg-card rounded-xl border border-surface-border p-4">
            <div class="text-sm text-text-secondary mb-1">Ожидают оплаты</div>
            <div class="text-2xl font-bold text-warning">{{ $stats['pending'] ?? 0 }}</div>
        </div>
        <div class="bg-card rounded-xl border border-surface-border p-4">
            <div class="text-sm text-text-secondary mb-1">Оплачено</div>
            <div class="text-2xl font-bold text-success">{{ $stats['completed'] ?? 0 }}</div>
        </div>
        <div class="bg-card rounded-xl border border-surface-border p-4">
            <div class="text-sm text-text-secondary mb-1">Общая сумма</div>
            <div class="text-2xl font-bold text-text-primary">
                {{ number_format($stats['total_amount'] ?? 0, 0, ',', ' ') }} ₽
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.payments.index') }}" class="bg-card rounded-xl border border-surface-border p-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Статус</label>
                <select name="status" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
                    <option value="">Все</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Ожидание</option>
                    <option value="processing" {{ request('status') === 'processing' ? 'selected' : '' }}>Обработка</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Оплачено</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Ошибка</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Дата от</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Дата до</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors">
                    Применить
                </button>
            </div>
        </div>
    </form>

    <div class="bg-card rounded-xl border border-surface-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-surface-border bg-surface-lighter">
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">ID</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Организация</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Тип</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Сумма</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Статус</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Транзакция</th>
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Дата</th>
                        <th class="text-right py-3 px-4 text-sm font-semibold text-text-secondary">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                    <tr class="border-b border-surface-border hover:bg-surface-lighter">
                        <td class="py-3 px-4 text-text-primary">#{{ $payment->id }}</td>
                        <td class="py-3 px-4 text-text-primary">{{ $payment->tenant->name ?? 'Неизвестно' }}</td>
                        <td class="py-3 px-4 text-text-primary">
                            @if($payment->payment_type === 'screen_booking')
                                <span class="text-xs">Реклама</span>
                            @else
                                <span class="text-xs">Событие</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 font-semibold text-text-primary">
                            {{ number_format($payment->amount, 0, ',', ' ') }} ₽
                        </td>
                        <td class="py-3 px-4">
                            @if($payment->status === 'completed')
                                <span class="px-2 py-1 bg-success/10 text-success rounded text-xs">Оплачено</span>
                            @elseif($payment->status === 'pending')
                                <span class="px-2 py-1 bg-warning/10 text-warning rounded text-xs">Ожидание</span>
                            @elseif($payment->status === 'processing')
                                <span class="px-2 py-1 bg-info/10 text-info rounded text-xs">Обработка</span>
                            @elseif($payment->status === 'failed')
                                <span class="px-2 py-1 bg-danger/10 text-danger rounded text-xs">Ошибка</span>
                            @else
                                <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded text-xs">{{ $payment->status }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-text-secondary text-sm">
                            {{ $payment->transaction_id ?? '-' }}
                        </td>
                        <td class="py-3 px-4 text-text-secondary text-sm">
                            {{ $payment->created_at->format('d.m.Y H:i') }}
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a href="{{ route('admin.payments.show', $payment) }}" class="text-accent hover:text-accent-hover text-sm">
                                Подробнее
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-8 text-text-secondary">Нет платежей</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
        <div class="px-4 py-3 border-t border-surface-border">
            {{ $payments->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
