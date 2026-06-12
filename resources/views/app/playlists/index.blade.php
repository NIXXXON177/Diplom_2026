@extends('layouts.app')

@section('title', 'Плейлисты')

@section('content')
    <x-page-header title="Плейлисты" subtitle="Очереди роликов по экранам">
        <x-slot:actions>
            <x-btn variant="primary">Создать плейлист</x-btn>
        </x-slot:actions>
    </x-page-header>

    <x-table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Название</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Экран</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Кол-во роликов</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Общая длит.</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Обновлён</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Действия</th>
        </x-slot:head>
        @forelse($playlists as $playlist)
            <tr class="odd:bg-white even:bg-gray-50/40">
                <td class="px-4 py-3 text-sm text-ink">{{ present($playlist->name) }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ present($playlist->screen?->name) }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ $playlist->count ?? 0 }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ sprintf('%d:%02d', floor(($playlist->duration ?? 0) / 60), ($playlist->duration ?? 0) % 60) }}</td>
                <td class="px-4 py-3 text-sm text-ink">{{ $playlist->updated_at?->diffForHumans() ?? '—' }}</td>
                <td class="px-4 py-3">
                    <x-btn variant="ghost" size="sm" :href="route('playlists.edit', $playlist->screen)">Изменить</x-btn>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-4 py-8">
                    <x-empty-state title="Плейлисты не сформированы" description="Добавьте ролики в экраны и создайте первую очередь." />
                </td>
            </tr>
        @endforelse
    </x-table>
@endsection
