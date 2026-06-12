@extends('layouts.admin')
@section('layout-mode', 'system')
@section('page-title', 'Экраны')
@section('title', 'Экраны')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h2 class="text-2xl font-semibold text-[#1E3A5F]">Экраны</h2>
        <button type="button" class="rounded-md bg-[#1E3A5F] px-4 py-2 text-sm font-medium text-white hover:bg-[#2C5F8A]">
            Добавить экран
        </button>
    </div>

    <div class="overflow-hidden rounded-lg border border-[#E0E0E0] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse">
                <thead class="bg-[#F1F3F5]">
                    <tr>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Название</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Зона</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Разрешение</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-left text-xs font-semibold uppercase text-[#475569]">Статус</th>
                        <th class="border-b border-[#E0E0E0] px-4 py-3 text-right text-xs font-semibold uppercase text-[#475569]">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($screens as $screen)
                    <tr class="odd:bg-white even:bg-[#FAFAFA]">
                        <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm font-medium text-[#334155]">{{ $screen->name }}</td>
                        <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $screen->zone_name ?: ($screen->location ?? '—') }}</td>
                        <td class="border-b border-[#E0E0E0] px-4 py-3 text-sm text-[#334155]">{{ $screen->width_px ?? 0 }} × {{ $screen->height_px ?? 0 }}</td>
                        <td class="border-b border-[#E0E0E0] px-4 py-3">
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium {{ ($screen->is_active ?? true) ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#E5E7EB] text-[#4B5563]' }}">
                                {{ ($screen->is_active ?? true) ? 'Активен' : 'Неактивен' }}
                            </span>
                        </td>
                        <td class="border-b border-[#E0E0E0] px-4 py-3 text-right">
                            <div class="flex justify-end gap-3 text-sm">
                                <a href="{{ route('admin.screens.edit', $screen) }}" class="font-medium text-[#2C5F8A] hover:text-[#1E3A5F]">Редактировать</a>
                                <span class="text-[#94A3B8]">Удалить</span>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-sm text-[#64748B]">Нет экранов</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($screens->hasPages())
        <div class="border-t border-[#E0E0E0] px-6 py-4">
            {{ $screens->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

