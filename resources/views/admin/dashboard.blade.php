@extends('layouts.admin')
@section('page-title', 'Рабочий стол')
@section('title', 'Планирование эфира')
@section('content')
@php
    $fmtMin = fn (int $sec) => sprintf('%d:%02d', intdiv(max(0, $sec), 60), max(0, $sec) % 60);
@endphp
<div class="space-y-8">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-2xl font-semibold text-[#1E3A5F]">Работа с рекламным эфиром</h2>
            <p class="mt-1 text-sm text-[#64748B]">План на неделю, заявки и передача плейлистов — без общей «пультастатистики».</p>
        </div>
        <span class="shrink-0 rounded-full bg-white px-3 py-1 text-xs font-medium text-[#475569] shadow-sm ring-1 ring-[#E2E8F0]">
            {{ now()->translatedFormat('l, d.m.Y') }}
        </span>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('admin.playlists.index') }}" class="group rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:border-[#2C5F8A]/40 hover:shadow-md">
            <h3 class="text-sm font-semibold text-[#1E3A5F]">Плейлисты</h3>
            <p class="mt-2 text-xs text-[#64748B]">Очередь роликов, повторы, экспорт CSV и статус монтажа.</p>
            <span class="mt-3 inline-block text-xs font-medium text-[#2C5F8A] group-hover:underline">Открыть →</span>
        </a>
        <a href="{{ route('admin.playlists.airtime') }}" class="group rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:border-[#2C5F8A]/40 hover:shadow-md">
            <h3 class="text-sm font-semibold text-[#1E3A5F]">Матрица эфира</h3>
            <p class="mt-2 text-xs text-[#64748B]">Даты × экраны — остаток свободного времени после заявок.</p>
            <span class="mt-3 inline-block text-xs font-medium text-[#2C5F8A] group-hover:underline">Открыть →</span>
        </a>
        <a href="{{ route('admin.screen-bookings.index') }}" class="group rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:border-[#2C5F8A]/40 hover:shadow-md">
            <h3 class="text-sm font-semibold text-[#1E3A5F]">План рекламного трафика</h3>
            <p class="mt-2 text-xs text-[#64748B]">Заявки на экраны, частота показов, подтверждение.</p>
            <span class="mt-3 inline-block text-xs font-medium text-[#2C5F8A] group-hover:underline">Открыть →</span>
        </a>
        <a href="{{ route('admin.map.index') }}" class="group rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:border-[#2C5F8A]/40 hover:shadow-md">
            <h3 class="text-sm font-semibold text-[#1E3A5F]">Карта экранов</h3>
            <p class="mt-2 text-xs text-[#64748B]">Интерактивная схема ТРЦ и привязка зон.</p>
            <span class="mt-3 inline-block text-xs font-medium text-[#2C5F8A] group-hover:underline">Открыть →</span>
        </a>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="xl:col-span-2 overflow-hidden rounded-xl border border-[#E0E0E0] bg-white shadow-sm">
            <div class="border-b border-[#E0E0E0] px-5 py-4">
                <h3 class="text-base font-semibold text-[#1E3A5F]">План по дням (подтверждённые показы)</h3>
                <p class="mt-1 text-xs text-[#64748B]">Доход — доля суммы по договору, приходящаяся на каждый день периода. Секунды эфира — сумма показов×длительность по всем экранам за этот календарный день.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full border-collapse text-sm">
                    <thead class="bg-[#F1F3F5]">
                        <tr>
                            <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">День</th>
                            <th class="border-b border-[#E0E0E0] px-4 py-3 text-right text-xs font-semibold uppercase text-[#475569]">Роликов (слотов)</th>
                            <th class="border-b border-[#E0E0E0] px-4 py-3 text-right text-xs font-semibold uppercase text-[#475569]">Показов / день (сумма)</th>
                            <th class="border-b border-[#E0E0E0] px-4 py-3 text-right text-xs font-semibold uppercase text-[#475569]">Доход, ₽ / день</th>
                            <th class="border-b border-[#E0E0E0] px-4 py-3 text-right text-xs font-semibold uppercase text-[#475569]">Эфир, мин.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($weekRows as $row)
                            <tr class="odd:bg-white even:bg-[#FAFAFA]">
                                <td class="border-b border-[#E0E0E0] px-4 py-3 text-[#334155]">{{ $row['date']->translatedFormat('l, d.m') }}</td>
                                <td class="border-b border-[#E0E0E0] px-4 py-3 text-right tabular-nums">{{ $row['clips'] }}</td>
                                <td class="border-b border-[#E0E0E0] px-4 py-3 text-right tabular-nums">{{ $row['plays'] }}</td>
                                <td class="border-b border-[#E0E0E0] px-4 py-3 text-right tabular-nums">{{ number_format($row['revenue'], 2, ',', ' ') }}</td>
                                <td class="border-b border-[#E0E0E0] px-4 py-3 text-right tabular-nums">{{ $fmtMin($row['airtime_sec']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-5">
                <h3 class="text-sm font-semibold text-amber-950">Монтаж: ждут обновления</h3>
                <p class="mt-1 text-xs text-amber-900/80">Плейлист менялся после последней отметки «синхронизировано».</p>
                <ul class="mt-3 space-y-1.5 text-sm text-amber-950">
                    @forelse($montageAttention as $s)
                        <li>
                            <a href="{{ route('admin.playlists.show', $s) }}" class="font-medium underline-offset-2 hover:underline">{{ $s->name }}</a>
                        </li>
                    @empty
                        <li class="text-amber-900/70">Все актуальные.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-xl border border-[#E0E0E0] bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-[#1E3A5F]">Ожидают решения</h3>
                <ul class="mt-3 divide-y divide-[#ECECEC] text-sm">
                    @forelse($pendingAds as $b)
                        <li class="py-2 flex flex-col gap-0.5">
                            <span class="text-[#334155]">{{ $b->screen?->name ?? 'Экран' }}</span>
                            <span class="text-xs text-[#64748B]">{{ $b->tenant?->name ?? 'Арендатор' }} · до {{ $b->end_date?->format('d.m.Y') }}</span>
                            <a href="{{ route('admin.screen-bookings.index') }}" class="text-xs font-medium text-[#2C5F8A] hover:underline">В журнал заявок</a>
                        </li>
                    @empty
                        <li class="py-4 text-[#64748B] text-sm">Нет заявок в ожидании.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
