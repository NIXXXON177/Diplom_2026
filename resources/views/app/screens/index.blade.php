@extends('layouts.app')

@section('title', 'Экраны')

@section('content')
    <x-page-header title="Экраны" subtitle="Каталог экранов — разрешение задаёт администратор">
    </x-page-header>

    @if($screens->isEmpty())
        <x-empty-state icon="monitor" title="Экраны не добавлены" description="Справочник экранов заполняется администратором." />
    @else
        <x-table>
            <x-slot:head>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Название</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Зона</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Этаж</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Разрешение</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Статус</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Плейлист</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-ink-faint">Действия</th>
            </x-slot:head>
            @foreach($screens as $screen)
                @php($playlist = $screen->playlists->first())
                <tr class="odd:bg-white even:bg-gray-50/40">
                    <td class="px-4 py-3 text-sm text-ink">{{ $screen->name }}</td>
                    <td class="px-4 py-3 text-sm text-ink">{{ $screen->zone_name ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm text-ink">{{ $screen->floor ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm text-ink">{{ $screen->resolution() }}</td>
                    <td class="px-4 py-3">
                        <x-badge :status="$screen->is_active ? 'active' : 'inactive'" :text="$screen->is_active ? 'Активен' : 'Неактивен'" />
                    </td>
                    <td class="px-4 py-3 text-sm">
                        @if($playlist)
                            <a href="{{ route('playlists.edit', $screen) }}" class="text-primary-500 hover:underline">{{ present($playlist->original_name ?? $playlist->file_name) }}</a>
                        @else
                            <span class="text-ink-faint">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <x-btn variant="ghost" size="sm" :href="route('screens.show', $screen)">Просмотр</x-btn>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
@endsection
