@extends('layouts.admin')
@section('page-title', 'Отчеты')
@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-text-primary">Отчеты</h1>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <a href="{{ route('admin.reports.bookings') }}" class="bg-card rounded-xl border border-surface-border p-6 hover:border-primary transition-colors">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-primary/10 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-text-primary">Отчет по заявкам</h3>
                    <p class="text-sm text-text-secondary">Детальная информация о всех заявках</p>
                </div>
            </div>
        </a>

        <a href="{{ route('admin.reports.financial') }}" class="bg-card rounded-xl border border-surface-border p-6 hover:border-primary transition-colors">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-accent/10 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-text-primary">Финансовый отчет</h3>
                    <p class="text-sm text-text-secondary">Выручка и финансовые показатели</p>
                </div>
            </div>
        </a>

        <a href="{{ route('admin.reports.events') }}" class="bg-card rounded-xl border border-surface-border p-6 hover:border-primary transition-colors">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-info/10 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-info" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-text-primary">Отчет по событиям</h3>
                    <p class="text-sm text-text-secondary">Информация о мероприятиях</p>
                </div>
            </div>
        </a>
    </div>
</div>
@endsection
