@extends('layouts.app')

@section('title', $video->original_name ?? $video->file_name ?? 'Видеоролик')

@section('content')
    @php
        $statusName = $video->status?->name ?? '—';
        $seconds = (int) ($video->duration_sec ?? 0);
        $duration = sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
        $inPlaylist = $video->screenBookings->isNotEmpty();
    @endphp

    <x-page-header :title="$video->original_name ?? $video->file_name" subtitle="Просмотр и параметры ролика">
        <x-slot:actions>
            <x-btn variant="secondary" :href="route('videos.index')">← К списку</x-btn>
        </x-slot:actions>
    </x-page-header>

    @if($fileExists)
        <x-card class="mb-6 overflow-hidden p-0">
            <div class="border-b border-surface-border bg-surface-subtle px-4 py-3">
                <h2 class="text-sm font-semibold text-ink">Предпросмотр</h2>
            </div>
            <div class="flex justify-center bg-slate-900 p-6">
                <video controls class="max-h-[480px] max-w-full rounded-lg" preload="metadata">
                    <source src="{{ route('videos.stream', $video) }}" type="{{ $streamMime }}">
                    Ваш браузер не поддерживает воспроизведение видео.
                </video>
            </div>
        </x-card>
    @else
        <x-card class="mb-6 border-amber-200 bg-amber-50">
            <p class="text-sm text-amber-900">
                Файл на диске не найден (путь: <span class="font-mono text-xs">{{ $video->file_path ?? 'не указан' }}</span>).
                Импортируйте ролик заново или проверьте хранилище <code class="text-xs">storage/app/public</code>.
            </p>
        </x-card>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card class="lg:col-span-2">
            <h2 class="mb-4 text-sm font-semibold text-ink">Сведения о файле</h2>
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-ink-faint">Имя файла</dt>
                    <dd class="mt-0.5 text-sm text-ink">{{ $video->file_name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-faint">Арендатор</dt>
                    <dd class="mt-0.5 text-sm text-ink">{{ $video->tenant?->company_name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-faint">Разрешение</dt>
                    <dd class="mt-0.5 text-sm text-ink">
                        @if($video->width_px && $video->height_px)
                            {{ $video->width_px }} × {{ $video->height_px }}
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-faint">Длительность</dt>
                    <dd class="mt-0.5 text-sm text-ink">{{ $duration }}@if($video->duration_sec) ({{ $video->duration_sec }} сек)@endif</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-faint">Размер</dt>
                    <dd class="mt-0.5 text-sm text-ink">{{ number_format($video->file_size_mb ?? 0, 2) }} МБ</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-faint">Кодек / FPS</dt>
                    <dd class="mt-0.5 text-sm text-ink">{{ $video->codec ?? '—' }} · {{ $video->fps ?? '—' }} к/с</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-faint">Рекомендуемая зона</dt>
                    <dd class="mt-0.5 text-sm text-ink">{{ $video->recommended_zone ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-faint">Дата импорта</dt>
                    <dd class="mt-0.5 text-sm text-ink">{{ $video->created_at?->format('d.m.Y H:i') ?? '—' }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card>
            <h2 class="mb-3 text-sm font-semibold text-ink">Статус в системе</h2>
            @if($inPlaylist)
                <x-badge status="active" text="В плейлисте" />
            @else
                <x-badge status="warning" text="Импортирован" />
            @endif
            <p class="mt-3 text-sm text-ink-muted">Модерация: {{ present($statusName) }}</p>
            @if($video->approved_at)
                <p class="mt-1 text-xs text-ink-faint">Одобрен: {{ present_date($video->approved_at, 'd.m.Y H:i') }}</p>
            @endif
        </x-card>
    </div>

    @if($video->screenBookings->isNotEmpty())
        <x-card class="mt-6">
            <h2 class="mb-4 text-sm font-semibold text-ink">Используется на экранах</h2>
            <x-table>
                <x-slot:head>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Экран</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Разрешение экрана</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Совпадение</th>
                </x-slot:head>
                @foreach($video->screenBookings as $booking)
                    @php($screen = $booking->screen)
                    @continue(!$screen)
                    <tr>
                        <td class="px-4 py-3 text-sm text-ink">{{ $screen->name }}</td>
                        <td class="px-4 py-3 text-sm text-ink">{{ $screen->width_px }} × {{ $screen->height_px }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if($video->matchesScreen($screen))
                                <span class="text-green-700">Совпадает</span>
                            @else
                                <span class="text-amber-700">Разрешение отличается</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    @endif
@endsection
