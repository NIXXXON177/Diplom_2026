@extends('layouts.app')

@section('title', $isEdit ? 'Редактирование расписания' : 'Добавление расписания')

@php($selectedDays = old('days_of_week', $schedule->exists ? ($schedule->days_of_week ?? []) : [1,2,3,4,5]))

@section('content')
    <x-page-header :title="$isEdit ? 'Редактирование слота расписания' : 'Новый слот расписания'" subtitle="Дни недели и интервал времени показа плейлиста на экране" />

    <div class="mx-auto max-w-2xl">
        <x-card>
            <form
                action="{{ $isEdit ? route('schedules.update', $schedule) : route('schedules.store') }}"
                method="POST"
                class="space-y-4"
                data-guard
            >
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                <div>
                    <label for="screen_id" class="mb-1 block text-sm font-medium text-ink">Экран</label>
                    <select id="screen_id" name="screen_id" required
                        class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                        @foreach($allScreens as $screen)
                            <option value="{{ $screen->id }}" @selected((int) old('screen_id', $schedule->screen_id) === (int) $screen->id)>{{ $screen->name }}</option>
                        @endforeach
                    </select>
                    @error('screen_id')
                        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="playlist_id" class="mb-1 block text-sm font-medium text-ink">Плейлист (можно не указывать — будет «Основной плейлист»)</label>
                    <select id="playlist_id" name="playlist_id"
                        class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                        <option value="">Автовыбор основного для экрана</option>
                        @foreach($allPlaylists as $pl)
                            <option value="{{ $pl->id }}" @selected((int) old('playlist_id', $schedule->playlist_id) === (int) $pl->id) data-screen="{{ $pl->screen_id }}">
                                {{ $pl->screen->name ?? $pl->screen_id }} — {{ $pl->title }}
                            </option>
                        @endforeach
                    </select>
                    @error('playlist_id')
                        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <span class="mb-1 block text-sm font-medium text-ink">Дни недели (по календарю РФ)</span>
                    <div class="grid grid-cols-7 gap-2">
                        @foreach(['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'] as $idx => $day)
                            <label class="flex flex-col items-center justify-center rounded-lg border border-surface-border px-1 py-2 text-xs text-ink">
                                <input type="checkbox" name="days_of_week[]" value="{{ $idx + 1 }}" class="mb-1 h-3.5 w-3.5 rounded border-surface-border text-primary-500 focus:ring-primary-500/30" @checked(in_array($idx + 1, (array) $selectedDays, true))>
                                {{ $day }}
                            </label>
                        @endforeach
                    </div>
                    @error('days_of_week')
                        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="time_start" class="mb-1 block text-sm font-medium text-ink">Время начала</label>
                        <input id="time_start" type="time" name="time_start" required value="{{ old('time_start', $schedule->exists ? substr((string) $schedule->time_start, 0, 5) : '10:00') }}" class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                        @error('time_start')
                            <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="time_end" class="mb-1 block text-sm font-medium text-ink">Время окончания</label>
                        <input id="time_end" type="time" name="time_end" required value="{{ old('time_end', $schedule->exists ? substr((string) $schedule->time_end, 0, 5) : '22:00') }}" class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                        @error('time_end')
                            <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" id="is_active" value="1" class="h-4 w-4 rounded border-surface-border text-primary-500" @checked(old('is_active', $schedule->exists ? $schedule->is_active : true))>
                    <label for="is_active" class="text-sm text-ink">Слот активен</label>
                </div>

                <div class="border-t border-surface-border my-5"></div>
                <div class="flex justify-end gap-3">
                    <x-btn variant="secondary" :href="route('schedules.index')">Отмена</x-btn>
                    <x-btn variant="primary" type="submit">{{ $isEdit ? 'Сохранить' : 'Создать слот' }}</x-btn>
                </div>
            </form>
        </x-card>
    </div>
@endsection
