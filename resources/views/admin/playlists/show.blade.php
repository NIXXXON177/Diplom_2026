@extends('layouts.admin')
@section('layout-mode', 'system')
@section('page-title', 'Плейлист экрана')
@section('title', 'Плейлист')
@section('content')
@php
    $fmtMin = fn (int $sec) => sprintf('%d:%02d', intdiv(max(0, $sec), 60), max(0, $sec) % 60);
@endphp
<div class="space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <h2 class="text-2xl font-semibold text-[#1E3A5F]">Экран: {{ $screen->name }}</h2>
            <p class="mt-1 text-sm text-[#64748B]">Очерёдность роликов, повторы по договору (показов в день) и загрузка лимита эфира.</p>
            <div class="mt-3 flex flex-wrap gap-2 text-xs">
                @if($montageStale)
                    <span class="rounded-full bg-amber-100 px-2 py-1 font-medium text-amber-900">Монтаж: требуется обновление ролика</span>
                @else
                    <span class="rounded-full bg-emerald-50 px-2 py-1 font-medium text-emerald-800">Монтаж: без неснятых изменений</span>
                @endif
                <span class="rounded-full bg-slate-100 px-2 py-1 text-[#475569]">Лимит эфира экрана: {{ $fmtMin($capacity) }} / день</span>
                <span class="rounded-full bg-slate-100 px-2 py-1 text-[#475569]">Сегодня остаток эфира: {{ $fmtMin($todayRemaining) }}</span>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.playlists.index') }}" class="rounded-md border border-[#CBD5E1] px-4 py-2 text-sm font-medium text-[#475569] hover:bg-[#F8FAFC]">Назад</a>
            <a href="{{ route('admin.playlists.print', $screen) }}" target="_blank" class="rounded-md border border-[#CBD5E1] px-4 py-2 text-sm font-medium text-[#475569] hover:bg-[#F8FAFC]">Печать</a>
            <a href="{{ route('admin.playlists.export-montage', $screen) }}" class="rounded-md bg-[#1E3A5F] px-4 py-2 text-sm font-medium text-white hover:bg-[#2C5F8A]">CSV для монтажа</a>
            <form action="{{ route('admin.playlists.ack-montage', $screen) }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-900 hover:bg-emerald-100">Монтаж синхронизирован</button>
            </form>
        </div>
    </div>

    @if(! $playlistFitsPeakDay && $playlistRows->isNotEmpty())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
            Сумма «секунд эфира в день» по всем роликам ({{ $fmtMin($periodTotals['sec_per_day']) }}) превышает дневной лимит экрана ({{ $fmtMin($capacity) }}). Нужно снизить показы или сократить период.
        </div>
    @endif

    <div class="rounded-lg border border-[#E0E0E0] bg-[#FAFAFA] px-4 py-3 text-sm text-[#475569]">
        <strong class="text-[#1E3A5F]">Как считается нагрузка:</strong>
        секунды эфира за день по ролику = «показов в день» × длительность ролика. За период договора: это значение умножается на число календарных дней между датами начала и конца включительно. Лимит задаётся в карточке экрана (секунд рекламы в сутки).
    </div>

    <div class="overflow-hidden rounded-lg border border-[#E0E0E0] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-sm">
                <thead class="bg-[#F1F3F5]">
                    <tr>
                        <th class="border-b border-[#E0E0E0] px-3 py-2 text-left text-xs font-semibold uppercase text-[#475569]">#</th>
                        <th class="border-b border-[#E0E0E0] px-3 py-2 text-left text-xs font-semibold uppercase text-[#475569]">Название</th>
                        <th class="border-b border-[#E0E0E0] px-3 py-2 text-left text-xs font-semibold uppercase text-[#475569]">Длит.</th>
                        <th class="border-b border-[#E0E0E0] px-3 py-2 text-left text-xs font-semibold uppercase text-[#475569]">Показов / день</th>
                        <th class="border-b border-[#E0E0E0] px-3 py-2 text-left text-xs font-semibold uppercase text-[#475569]">Период</th>
                        <th class="border-b border-[#E0E0E0] px-3 py-2 text-left text-xs font-semibold uppercase text-[#475569]">Дней</th>
                        <th class="border-b border-[#E0E0E0] px-3 py-2 text-left text-xs font-semibold uppercase text-[#475569]">Всего показов</th>
                        <th class="border-b border-[#E0E0E0] px-3 py-2 text-left text-xs font-semibold uppercase text-[#475569]">Сек. / день</th>
                        <th class="border-b border-[#E0E0E0] px-3 py-2 text-left text-xs font-semibold uppercase text-[#475569]">Сек. за период</th>
                        <th class="border-b border-[#E0E0E0] px-3 py-2 text-left text-xs font-semibold uppercase text-[#475569]">В лимит</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($playlistRows as $row)
                        @php
                            $fits = $row->sec_per_day <= $capacity;
                        @endphp
                        <tr class="odd:bg-white even:bg-[#FAFAFA]">
                            <td class="border-b border-[#E0E0E0] px-3 py-2 font-medium text-[#334155]">{{ $row->position }}</td>
                            <td class="border-b border-[#E0E0E0] px-3 py-2 text-[#334155]">{{ $row->booking->media->original_name ?? $row->booking->media->file_name ?? '—' }}</td>
                            <td class="border-b border-[#E0E0E0] px-3 py-2 text-[#64748B]">{{ $row->booking->media->duration_sec ?? 0 }} сек</td>
                            <td class="border-b border-[#E0E0E0] px-3 py-2 text-[#334155]">{{ $row->plays_per_day }}</td>
                            <td class="border-b border-[#E0E0E0] px-3 py-2 text-[#64748B] whitespace-nowrap">{{ $row->booking->start_date?->format('d.m.Y') }} — {{ $row->booking->end_date?->format('d.m.Y') }}</td>
                            <td class="border-b border-[#E0E0E0] px-3 py-2">{{ $row->days }}</td>
                            <td class="border-b border-[#E0E0E0] px-3 py-2">{{ $row->total_plays }}</td>
                            <td class="border-b border-[#E0E0E0] px-3 py-2 font-medium {{ $fits ? 'text-[#334155]' : 'text-red-600' }}">{{ $row->sec_per_day }}</td>
                            <td class="border-b border-[#E0E0E0] px-3 py-2">{{ $row->total_airtime_sec }}</td>
                            <td class="border-b border-[#E0E0E0] px-3 py-2">
                                @if($fits)
                                    <span class="text-emerald-700">да</span>
                                @else
                                    <span class="font-medium text-red-600">нет</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-8 text-center text-[#64748B]">На экране пока нет роликов в очереди (или заявки без медиа).</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($playlistRows->isNotEmpty())
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-lg border border-[#E0E0E0] bg-white p-5 shadow-sm">
                <h3 class="text-base font-semibold text-[#1E3A5F] mb-3">Импорт названий (очередь)</h3>
                <p class="text-xs text-[#64748B] mb-3">Вставьте список названий роликов — по одному в строке, в нужном порядке. Совпадающие с медиафайлами элементы переупорядочатся сверху вниз.</p>
                <form action="{{ route('admin.playlists.import-names', $screen) }}" method="POST" class="space-y-3">
                    @csrf
                    <textarea name="lines" rows="8" required class="w-full rounded-md border border-[#CBD5E1] px-3 py-2 text-sm text-[#334155]" placeholder="Ролик 1&#10;Ролик 2">{{ old('lines') }}</textarea>
                    @error('lines')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="rounded-md bg-[#1E3A5F] px-4 py-2 text-sm font-medium text-white hover:bg-[#2C5F8A]">Применить порядок</button>
                </form>
            </div>
            <div class="rounded-lg border border-[#E0E0E0] bg-white p-5 shadow-sm">
                <h3 class="text-base font-semibold text-[#1E3A5F] mb-3">Итого по очереди</h3>
                <ul class="space-y-2 text-sm text-[#475569]">
                    <li>Роликов в очереди: <strong>{{ $periodTotals['clips'] }}</strong></li>
                    <li>Суммарная нагрузка на один календарный день внутри пересекающихся кампаний: <strong>{{ $fmtMin($periodTotals['sec_per_day']) }}</strong></li>
                </ul>
                <p class="mt-4 text-xs text-[#64748B]">Точную загрузку по каждому дню смотрите в «матрице свободного эфира»: там учитываются все экраны и календарь.</p>
                <a href="{{ route('admin.playlists.airtime') }}" class="mt-3 inline-flex text-sm font-medium text-[#2C5F8A] hover:text-[#1E3A5F]">Открыть матрицу эфира →</a>
            </div>
        </div>
    @endif
</div>
@endsection
