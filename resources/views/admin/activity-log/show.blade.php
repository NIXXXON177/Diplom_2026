@extends('layouts.admin')
@section('page-title', 'Детали изменения')
@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('admin.activity-log.index') }}" class="inline-flex items-center text-sm text-text-secondary hover:text-text-primary">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Назад к списку
        </a>
    </div>

    <div class="bg-card rounded-xl p-6 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="text-sm font-medium text-text-secondary mb-4">Основная информация</h3>
                <dl class="space-y-3">
                    <div>
                        <dt class="text-xs text-text-muted mb-1">ID записи</dt>
                        <dd class="text-sm text-text-primary">{{ $activity->id }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-muted mb-1">Дата и время</dt>
                        <dd class="text-sm text-text-primary">{{ $activity->created_at->format('d.m.Y H:i:s') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-muted mb-1">Действие</dt>
                        <dd class="text-sm">
                            <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium
                                @if($activity->event === 'created') bg-success/20 text-success
                                @elseif($activity->event === 'updated') bg-info/20 text-info
                                @elseif($activity->event === 'deleted') bg-danger/20 text-danger
                                @else bg-surface-lighter text-text-primary @endif">
                                {{ match($activity->event) {
                                    'created' => 'Создано',
                                    'updated' => 'Обновлено',
                                    'deleted' => 'Удалено',
                                    default => ucfirst($activity->event),
                                } }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-muted mb-1">Описание</dt>
                        <dd class="text-sm text-text-primary">{{ $activity->description }}</dd>
                    </div>
                </dl>
            </div>

            <div>
                <h3 class="text-sm font-medium text-text-secondary mb-4">Пользователь</h3>
                <dl class="space-y-3">
                    @if($activity->causer)
                    <div>
                        <dt class="text-xs text-text-muted mb-1">Имя</dt>
                        <dd class="text-sm text-text-primary">{{ $activity->causer->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-muted mb-1">Email</dt>
                        <dd class="text-sm text-text-primary">{{ $activity->causer->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-muted mb-1">ID пользователя</dt>
                        <dd class="text-sm text-text-primary">{{ $activity->causer_id }}</dd>
                    </div>
                    @else
                    <div>
                        <dt class="text-xs text-text-muted mb-1">Пользователь</dt>
                        <dd class="text-sm text-text-muted">Система</dd>
                    </div>
                    @endif
                </dl>
            </div>
        </div>

        @if($activity->subject)
        <div>
            <h3 class="text-sm font-medium text-text-secondary mb-4">Объект</h3>
            <dl class="space-y-3">
                <div>
                    <dt class="text-xs text-text-muted mb-1">Тип</dt>
                    <dd class="text-sm text-text-primary">
                        {{ match($activity->subject_type) {
                            'App\\Models\\Event' => 'Мероприятие',
                            'App\\Models\\ScreenBooking' => 'Бронирование экрана',
                            'App\\Models\\ZoneBooking' => 'Бронирование зоны',
                            'App\\Models\\MediaFile' => 'Медиафайл',
                            'App\\Models\\Payment' => 'Платёж',
                            default => class_basename($activity->subject_type),
                        } }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-text-muted mb-1">ID объекта</dt>
                    <dd class="text-sm text-text-primary">{{ $activity->subject_id }}</dd>
                </div>
            </dl>
        </div>
        @endif

        @if($activity->properties && $activity->properties->has('attributes') && $activity->properties->has('old'))
        <div>
            <h3 class="text-sm font-medium text-text-secondary mb-4">Изменения</h3>
            <div class="bg-surface rounded-lg p-4 space-y-3">
                @php
                    $attributes = $activity->properties->get('attributes', []);
                    $old = $activity->properties->get('old', []);
                @endphp
                @foreach($attributes as $key => $value)
                    @if(isset($old[$key]) && $old[$key] != $value)
                    <div class="rounded-md border border-surface-border bg-card/80 px-3 py-2">
                        <div class="text-xs font-medium text-text-secondary mb-1">{{ $key }}</div>
                        <div class="text-sm">
                            <span class="text-danger line-through">{{ is_array($old[$key]) ? json_encode($old[$key]) : $old[$key] }}</span>
                            <span class="mx-2 text-text-muted">→</span>
                            <span class="text-success">{{ is_array($value) ? json_encode($value) : $value }}</span>
                        </div>
                    </div>
                    @endif
                @endforeach
            </div>
        </div>
        @endif

        @if($activity->properties)
        <div>
            <h3 class="text-sm font-medium text-text-secondary mb-4">Полные данные</h3>
            <div class="bg-surface rounded-lg p-4">
                <pre class="text-xs text-text-secondary overflow-x-auto">{{ json_encode($activity->properties->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
