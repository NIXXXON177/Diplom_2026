@extends('layouts.admin')
@section('layout-mode', 'system')
@section('page-title', 'Матрица эфира')
@section('title', 'Свободный эфир по экранам')
@section('content')
@php
    $fmtMin = fn (int $sec) => sprintf('%d:%02d', intdiv(max(0, $sec), 60), max(0, $sec) % 60);
@endphp
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-semibold text-[#1E3A5F]">Остаток экранного времени</h2>
            <p class="mt-1 text-sm text-[#64748B]">По горизонтали — дни, по вертикали — экраны. В ячейке: остаток свободных секунд эфира после учёта заявок (ожидающих и подтверждённых).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.playlists.index') }}" class="rounded-md border border-[#CBD5E1] px-4 py-2 text-sm text-[#475569] hover:bg-[#F8FAFC]">К плейлистам</a>
            <form method="GET" class="flex flex-wrap items-center gap-2 text-sm">
                <label class="text-[#64748B]">С</label>
                <input type="date" name="from" value="{{ $start->format('Y-m-d') }}" class="rounded-md border border-[#CBD5E1] px-2 py-1">
                <label class="text-[#64748B]">Дней</label>
                <input type="number" name="days" value="{{ $days }}" min="1" max="31" class="w-16 rounded-md border border-[#CBD5E1] px-2 py-1">
                <button type="submit" class="rounded-md bg-[#1E3A5F] px-3 py-1.5 font-medium text-white hover:bg-[#2C5F8A]">Показать</button>
            </form>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-[#E0E0E0] bg-white shadow-sm">
        <table class="min-w-full border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="bg-[#F1F3F5]">
                    <th class="sticky left-0 z-10 border-b border-[#E0E0E0] bg-[#F1F3F5] px-3 py-2 text-left font-semibold text-[#475569] whitespace-nowrap">Экран</th>
                    @foreach($dates as $d)
                        <th class="border-b border-l border-[#E0E0E0] px-2 py-2 text-center font-semibold text-[#475569] whitespace-nowrap min-w-[5.5rem]">
                            {{ $d->format('d.m') }}<br><span class="font-normal text-[#64748B]">{{ $d->translatedFormat('D') }}</span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($screens as $screen)
                    <tr class="odd:bg-white even:bg-[#FAFAFA]">
                        <td class="sticky left-0 z-10 border-b border-[#E0E0E0] bg-inherit px-3 py-2 font-medium text-[#334155] whitespace-nowrap">{{ $screen->name }}</td>
                        @foreach($matrix[$screen->id] ?? [] as $cell)
                            @php
                                $low = $cell['remaining'] < max(120, (int)($cell['capacity'] * 0.1));
                            @endphp
                            <td class="border-b border-l border-[#E0E0E0] px-2 py-2 text-center {{ $low ? 'bg-amber-50 text-amber-900' : ($cell['remaining'] <= 0 ? 'bg-red-50 text-red-800 font-medium' : 'text-[#334155]') }}">
                                {{ $fmtMin($cell['remaining']) }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
