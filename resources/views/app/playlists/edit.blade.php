@extends('layouts.app')

@section('title', 'Редактирование плейлиста')

@section('content')
    <x-page-header :title="'Плейлист '.$playlist->name" subtitle="Управление порядком роликов">
        <x-slot:actions>
            <x-btn variant="ghost" :href="route('playlists.index')">← Назад</x-btn>
            <x-btn variant="primary" id="save-order-btn">Сохранить порядок</x-btn>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-card class="xl:col-span-2">
            <ul id="playlist-sortable" class="space-y-2">
                @forelse($items as $idx => $item)
                    <li class="flex items-center gap-3 rounded-lg border border-surface-border bg-white px-3 py-2" data-id="{{ $item->id }}">
                        <span class="cursor-grab text-ink-faint">⋮⋮</span>
                        <span class="w-8 text-sm text-ink-muted">{{ $idx + 1 }}</span>
                        <span class="flex-1 text-sm text-ink">{{ $item->media->original_name ?? $item->media->file_name }}</span>
                        <span class="rounded-full bg-primary-50 px-2 py-0.5 text-xs text-primary-500">{{ sprintf('%d:%02d', floor(($item->media->duration_sec ?? 0) / 60), ($item->media->duration_sec ?? 0) % 60) }}</span>
                        <x-btn variant="ghost" size="sm" class="text-red-600 hover:bg-red-50 hover:text-red-700">Удалить</x-btn>
                    </li>
                @empty
                    <li class="rounded-lg border border-dashed border-surface-border p-4 text-sm text-ink-muted">В плейлисте пока нет роликов.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card>
            <h3 class="text-sm font-semibold text-ink">Добавить ролик</h3>
            <div class="mt-3 max-h-[420px] space-y-2 overflow-y-auto">
                @forelse($availableVideos as $video)
                    <form action="{{ route('playlists.items.store', $playlist) }}" method="POST" class="flex items-center justify-between rounded-lg border border-surface-border p-2">
                        @csrf
                        <input type="hidden" name="media_id" value="{{ $video->id }}">
                        <span class="mr-2 truncate text-sm text-ink">{{ $video->original_name ?? $video->file_name }}</span>
                        <x-btn variant="secondary" size="sm" type="submit">Добавить</x-btn>
                    </form>
                @empty
                    <p class="text-sm text-ink-muted">Свободных роликов нет.</p>
                @endforelse
            </div>
        </x-card>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
        const list = document.getElementById('playlist-sortable');
        if (list) {
            Sortable.create(list, { animation: 150 });
            document.getElementById('save-order-btn')?.addEventListener('click', async () => {
                const order = Array.from(list.querySelectorAll('[data-id]')).map((item) => Number(item.dataset.id));
                try {
                    const response = await fetch("{{ route('playlists.reorder', $playlist) }}", {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        },
                        body: JSON.stringify({ order }),
                    });
                    if (!response.ok) throw new Error('failed');
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: 'Порядок сохранён' } }));
                } catch (e) {
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', message: 'Не удалось сохранить порядок' } }));
                }
            });
        }
    </script>
@endpush
