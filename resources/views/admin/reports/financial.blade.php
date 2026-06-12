@extends('layouts.admin')
@section('page-title', 'Финансовый отчет')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-text-primary">Финансовый отчет</h1>
        <div class="flex gap-3">
            <form method="GET" action="{{ route('admin.reports.export') }}" class="inline">
                <input type="hidden" name="type" value="financial">
                <input type="hidden" name="format" value="csv">
                <input type="hidden" name="start_date" value="{{ $startDate }}">
                <input type="hidden" name="end_date" value="{{ $endDate }}">
                <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors">
                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    CSV
                </button>
            </form>
            <form method="GET" action="{{ route('admin.reports.export') }}" class="inline">
                <input type="hidden" name="type" value="financial">
                <input type="hidden" name="format" value="pdf">
                <input type="hidden" name="start_date" value="{{ $startDate }}">
                <input type="hidden" name="end_date" value="{{ $endDate }}">
                <button type="submit" class="px-4 py-2 bg-danger text-white rounded-lg hover:bg-danger/80 transition-colors">
                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    PDF
                </button>
            </form>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.reports.financial') }}" class="bg-card rounded-xl border border-surface-border p-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Дата начала</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Дата окончания</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors">
                    Применить
                </button>
            </div>
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-card rounded-xl border border-surface-border p-4">
            <div class="text-sm text-text-secondary mb-1">Выручка с рекламы</div>
            <div class="text-2xl font-bold text-text-primary">
                {{ number_format($summary['total_screen_revenue'] ?? 0, 0, ',', ' ') }} ₽
            </div>
        </div>
        <div class="bg-card rounded-xl border border-surface-border p-4">
            <div class="text-sm text-text-secondary mb-1">Выручка с событий</div>
            <div class="text-2xl font-bold text-text-primary">
                {{ number_format($summary['total_zone_revenue'] ?? 0, 0, ',', ' ') }} ₽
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
        <h2 class="text-lg font-semibold text-text-primary mb-4">Выручка по организациям</h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-surface-border">
                        <th class="text-left py-3 px-4 text-sm font-semibold text-text-secondary">Организация</th>
                        <th class="text-right py-3 px-4 text-sm font-semibold text-text-secondary">Выручка с рекламы</th>
                        <th class="text-right py-3 px-4 text-sm font-semibold text-text-secondary">Выручка с событий</th>
                        <th class="text-right py-3 px-4 text-sm font-semibold text-text-secondary">Общая выручка</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($byTenant as $tenant)
                    <tr class="border-b border-surface-border hover:bg-surface-lighter">
                        <td class="py-3 px-4 text-text-primary">{{ $tenant['name'] }}</td>
                        <td class="py-3 px-4 text-right text-text-primary">
                            {{ number_format($tenant['screen_revenue'], 0, ',', ' ') }} ₽
                        </td>
                        <td class="py-3 px-4 text-right text-text-primary">
                            {{ number_format($tenant['zone_revenue'], 0, ',', ' ') }} ₽
                        </td>
                        <td class="py-3 px-4 text-right font-semibold text-text-primary">
                            {{ number_format($tenant['total_revenue'], 0, ',', ' ') }} ₽
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center py-8 text-text-secondary">Нет данных</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
