@extends('layouts.admin')
@section('layout-mode', 'system')
@section('page-title', 'Плейлисты и эфир')
@section('title', 'Плейлисты')
@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-semibold text-[#1E3A5F]">Плейлисты по экранам</h2>
            <p class="mt-1 text-sm text-[#64748B]">Очередь роликов, нагрузка на эфир (показы × длительность за день) и статус передачи в монтаж.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.playlists.airtime', request()->except('page')) }}" class="rounded-md border border-[#CBD5E1] bg-white px-4 py-2 text-sm font-medium text-[#475569] hover:bg-[#F8FAFC]">
                Матрица свободного эфира
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-lg border border-[#E0E0E0] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse">
                <thead class="bg-[#F1F3F5]">
                    <tr>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Плейлист</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Экран</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Роликов в очереди</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Сек. эфира / день (сумма)</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Лимит экрана / день</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Монтаж</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-right text-xs font-semibold uppercase text-[#475569]">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($screens as $playlist)
                        <tr class="odd:bg-white even:bg-[#FAFAFA]">
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $playlist->playlist_name }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $playlist->screen->name }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $playlist->videos_count }}</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm font-medium {{ $playlist->over_capacity_day ? 'text-red-600' : 'text-[#334155]' }}">
                                {{ $playlist->period_sec_per_day }} сек
                                @if($playlist->over_capacity_day)
                                    <span class="ml-1 text-xs font-normal">перегруз</span>
                                @endif
                            </td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $playlist->capacity_sec }} сек</td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm">
                                @if($playlist->dirty_montage)
                                    <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">Есть изменения</span>
                                @else
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Синхронизировано</span>
                                @endif
                            </td>
                            <td class="border-b border-[#E0E0E0] px-4 py-3 text-right">
                                <a href="{{ route('admin.playlists.show', $playlist->screen->id) }}" class="text-sm font-medium text-[#2C5F8A] hover:text-[#1E3A5F]">Открыть</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-sm text-[#64748B]">Активных экранов с плейлистами пока нет.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
