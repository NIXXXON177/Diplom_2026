@extends('layouts.app')

@section('title', $isEdit ? 'Редактирование зоны' : 'Добавление зоны')

@section('content')
    <x-page-header :title="$isEdit ? 'Редактирование зоны' : 'Добавление зоны'" subtitle="Параметры коммерческой зоны" />

    <div class="mx-auto max-w-2xl">
        <x-card>
            <form class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-ink">Название</label>
                    <input type="text" value="{{ old('name', $zone->name) }}" class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink">Этаж</label>
                        <input type="number" value="{{ old('floor', $zone->floor) }}" class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink">Секция</label>
                        <input type="text" value="{{ old('section', $zone->section) }}" class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-ink">Описание</label>
                    <textarea rows="4" class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">{{ old('description', $zone->description) }}</textarea>
                </div>
                <div class="border-t border-surface-border my-5"></div>
                <div class="mt-6 flex justify-end gap-3">
                    <x-btn variant="secondary" :href="route('zones.index')">Отмена</x-btn>
                    <x-btn variant="primary">{{ $isEdit ? 'Сохранить изменения' : 'Создать зону' }}</x-btn>
                </div>
            </form>
        </x-card>
    </div>
@endsection
