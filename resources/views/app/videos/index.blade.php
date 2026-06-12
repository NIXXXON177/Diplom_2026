@extends('layouts.app')

@section('title', 'Видеоролики')

@section('content')
    <div x-data="{ importModal: false }">
        <x-page-header title="Видеоролики" subtitle="Библиотека рекламных материалов">
            <x-slot:actions>
                <x-btn variant="primary" x-on:click="importModal = true">Импортировать из папки</x-btn>
            </x-slot:actions>
        </x-page-header>

        <form method="GET" class="mb-4 flex flex-wrap gap-3">
            <select name="status" class="rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                <option value="">Все статусы</option>
                <option value="imported" @selected($status === 'imported')>Импортирован</option>
                <option value="in_playlist" @selected($status === 'in_playlist')>В плейлисте</option>
                <option value="archived" @selected($status === 'archived')>Архив</option>
            </select>
            <input type="text" name="search" value="{{ $search }}" placeholder="Поиск по названию файла" class="min-w-[260px] rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
            <x-btn variant="secondary" type="submit">Применить</x-btn>
        </form>

        <x-table>
            <x-slot:head>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Название</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Длительность</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Рекомендуемая зона</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Дата импорта</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Статус</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Действия</th>
            </x-slot:head>
            @forelse($videos as $video)
                @php
                    $seconds = (int) ($video->duration_sec ?? 0);
                    $duration = sprintf('%d:%02d', floor($seconds / 60), $seconds % 60);
                    $inPlaylist = $video->screenBookings->isNotEmpty();
                @endphp
                <tr class="odd:bg-white even:bg-gray-50/40">
                    <td class="px-4 py-3 text-sm text-ink">{{ present($video->original_name ?? $video->file_name) }}</td>
                    <td class="px-4 py-3 text-sm text-ink">{{ $duration }}</td>
                    <td class="px-4 py-3 text-sm text-ink">{{ $video->recommended_zone ?? $video->tenant?->company_name ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm text-ink">{{ present_date($video->created_at, 'd.m.Y H:i') }}</td>
                    <td class="px-4 py-3">
                        @if($inPlaylist)
                            <x-badge status="active" text="В плейлисте" />
                        @else
                            <x-badge status="warning" text="Импортирован" />
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <x-btn variant="ghost" size="sm" :href="route('videos.show', $video)">Открыть</x-btn>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8">
                        <x-empty-state icon="film" title="Видеоролики не найдены" description="Импортируйте пакет показа из папки approved_videos/ (playlist.json от смежной системы)." />
                    </td>
                </tr>
            @endforelse
        </x-table>

        <div
            x-show="importModal"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-4"
            x-cloak
        >
            <div x-on:click.away="importModal = false" class="w-full max-w-md rounded-xl border border-surface-border bg-white p-6 shadow-sm">
                <h3 class="text-base font-semibold text-ink">Импорт видеороликов</h3>
                <p class="mt-2 text-sm text-ink-muted">
                    Система прочитает папку approved_videos/ (пакет показа playlist.json от смежной системы или ZIP-архив) и импортирует одобренные ролики со статусом «Одобрено».
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <x-btn variant="secondary" x-on:click="importModal = false">Отмена</x-btn>
                    <form action="{{ route('videos.import') }}" method="POST">
                        @csrf
                        <x-btn variant="primary" type="submit">Импортировать</x-btn>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
