@extends('layouts.admin')
@section('layout-mode', 'system')
@section('page-title', 'Видеоролики')
@section('title', 'Видеоролики')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h2 class="text-2xl font-semibold text-[#1E3A5F]">Видеоролики</h2>
        <form action="{{ route('admin.media.import-folder') }}" method="POST">
            @csrf
            <button type="submit" class="rounded-md bg-[#1E3A5F] px-4 py-2 text-sm font-medium text-white hover:bg-[#2C5F8A]">
                Импортировать из папки
            </button>
        </form>
    </div>

    <div class="rounded-lg border border-[#E0E0E0] bg-white p-4 shadow-sm">
        <form action="{{ route('admin.media.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <label class="text-sm font-medium text-[#334155]">Статус:</label>
            <select name="status" onchange="this.form.submit()" class="rounded-md border border-[#D1D5DB] bg-white px-3 py-2 text-sm text-[#334155] focus:border-[#2C5F8A] focus:outline-none">
                <option value="">Все статусы</option>
                @foreach($statuses ?? [] as $status)
                    <option value="{{ $status->id }}" {{ request('status') == $status->id ? 'selected' : '' }}>{{ $status->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="overflow-hidden rounded-lg border border-[#E0E0E0] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse">
                <thead class="bg-[#F1F3F5]">
                    <tr>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Название файла</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Длительность (сек)</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Зона назначения</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Дата импорта</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Статус</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-right text-xs font-semibold uppercase text-[#475569]">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($media as $item)
                    <tr class="odd:bg-white even:bg-[#FAFAFA]">
                        <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $item->original_name ?? $item->file_name ?? '—' }}</td>
                        <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $item->duration_sec ?? '—' }}</td>
                        <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">
                            {{ $item->screenBookings->first()?->screen?->zone_name ?? 'Не назначена' }}
                        </td>
                        <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $item->created_at?->format('d.m.Y') ?? '—' }}</td>
                        <td class="border-b border-[#E0E0E0] px-4 py-3">
                            @php
                                $statusName = $item->status->name ?? '—';
                                $statusLabel = $statusName === 'Одобрено' ? 'В плейлисте' : 'Импортирован';
                            @endphp
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium {{ $statusLabel === 'В плейлисте' ? 'bg-[#DBEAFE] text-[#1E40AF]' : 'bg-[#E2E8F0] text-[#334155]' }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td class="border-b border-[#E0E0E0] px-4 py-3 text-right">
                            <a href="{{ route('admin.media.show', $item) }}" class="text-sm font-medium text-[#2C5F8A] hover:text-[#1E3A5F]">Просмотр</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-sm text-[#64748B]">Нет медиафайлов</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($media->hasPages())
        <div class="border-t border-[#E0E0E0] px-6 py-4">
            {{ $media->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

