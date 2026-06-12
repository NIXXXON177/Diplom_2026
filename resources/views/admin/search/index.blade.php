@extends('layouts.admin')
@section('page-title', 'Поиск')
@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-text-primary">Поиск</h1>

    <form method="GET" action="{{ route('admin.search.index') }}" class="bg-card rounded-xl border border-surface-border p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <div class="lg:col-span-2">
                <label class="block text-sm font-medium text-text-secondary mb-2">Поисковый запрос</label>
                <input type="text" name="q" id="search-query" value="{{ $query }}" placeholder="Введите текст для поиска..." 
                    class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary focus:ring-2 focus:ring-accent focus:border-accent">
            </div>
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Тип</label>
                <select name="type" id="search-type" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
                    <option value="all" {{ $type === 'all' ? 'selected' : '' }}>Все</option>
                    <option value="events" {{ $type === 'events' ? 'selected' : '' }}>События</option>
                    <option value="screen_bookings" {{ $type === 'screen_bookings' ? 'selected' : '' }}>Заявки на рекламу</option>
                    <option value="zone_bookings" {{ $type === 'zone_bookings' ? 'selected' : '' }}>Заявки на события</option>
                    <option value="media" {{ $type === 'media' ? 'selected' : '' }}>Медиафайлы</option>
                    <option value="tenants" {{ $type === 'tenants' ? 'selected' : '' }}>Арендаторы</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Статус</label>
                <select name="status" id="search-status" class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
                    <option value="">Все</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Ожидает</option>
                    <option value="confirmed" {{ $status === 'confirmed' ? 'selected' : '' }}>Подтверждено</option>
                    <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Отменено</option>
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Дата от</label>
                <input type="date" name="date_from" id="search-date-from" value="{{ $dateFrom }}" 
                    class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Дата до</label>
                <input type="date" name="date_to" id="search-date-to" value="{{ $dateTo }}" 
                    class="w-full px-4 py-2 border border-surface-border rounded-lg bg-surface text-text-primary">
            </div>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors">
                Найти
            </button>
            <a href="{{ route('admin.search.index') }}" class="px-6 py-2 border border-surface-border rounded-lg hover:bg-surface-lighter transition-colors">
                Сбросить
            </a>
        </div>
    </form>

    <div id="search-results" class="space-y-6"></div>

<script>
(function() {
    const searchQuery = document.getElementById('search-query');
    const searchType = document.getElementById('search-type');
    const searchStatus = document.getElementById('search-status');
    const searchDateFrom = document.getElementById('search-date-from');
    const searchDateTo = document.getElementById('search-date-to');
    const searchResults = document.getElementById('search-results');
    const searchForm = document.querySelector('form');
    
    let searchTimeout;
    
    function performSearch() {
        const params = new URLSearchParams();
        if (searchQuery.value) params.append('q', searchQuery.value);
        if (searchType.value && searchType.value !== 'all') params.append('type', searchType.value);
        if (searchStatus.value) params.append('status', searchStatus.value);
        if (searchDateFrom.value) params.append('date_from', searchDateFrom.value);
        if (searchDateTo.value) params.append('date_to', searchDateTo.value);
        
        if (params.toString() === '') {
            searchResults.innerHTML = `
                <div class="bg-card rounded-xl border border-surface-border p-12 text-center">
                    <svg class="w-16 h-16 text-text-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <p class="text-text-secondary">Введите поисковый запрос или выберите фильтры для начала поиска.</p>
                </div>
            `;
            return;
        }
        
        searchResults.innerHTML = '<div class="text-center py-8"><div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div></div>';
        
        fetch(`{{ route('admin.search.index') }}?${params.toString()}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            renderResults(data.results);
        })
        .catch(error => {
            console.error('Ошибка поиска:', error);
            searchResults.innerHTML = '<div class="bg-card rounded-xl border border-surface-border p-12 text-center"><p class="text-danger">Ошибка при выполнении поиска.</p></div>';
        });
    }
    
    function renderResults(results) {
        let html = '';
        
        if (results.events.length > 0) {
            html += `<div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">События (${results.events.length})</h2>
                <div class="space-y-3">`;
            results.events.forEach(event => {
                html += `<div class="p-4 bg-surface rounded-lg border border-surface-border hover:bg-surface-lighter transition-colors">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h3 class="font-semibold text-text-primary mb-1">${escapeHtml(event.title)}</h3>
                            <p class="text-sm text-text-secondary mb-2">${escapeHtml(event.description)}</p>
                            <div class="flex items-center gap-4 text-xs text-text-secondary">
                                <span>Дата: ${event.start_date} - ${event.end_date}</span>
                                <span>Статус: ${escapeHtml(event.status)}</span>
                            </div>
                        </div>
                        <a href="${event.url}" class="text-accent hover:text-accent-hover text-sm font-medium">Открыть</a>
                    </div>
                </div>`;
            });
            html += `</div></div>`;
        }
        
        if (results.screen_bookings.length > 0) {
            html += `<div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Заявки на рекламу (${results.screen_bookings.length})</h2>
                <div class="space-y-3">`;
            results.screen_bookings.forEach(booking => {
                const statusClass = booking.status === 'confirmed' ? 'bg-success/20 text-success' : (booking.status === 'pending' ? 'bg-warning/20 text-warning' : 'bg-danger/20 text-danger');
                html += `<div class="p-4 bg-surface rounded-lg border border-surface-border hover:bg-surface-lighter transition-colors">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h3 class="font-semibold text-text-primary mb-1">Экран: ${escapeHtml(booking.screen_name)}</h3>
                            <p class="text-sm text-text-secondary mb-2">Организация: ${escapeHtml(booking.tenant_name)}</p>
                            <div class="flex items-center gap-4 text-xs text-text-secondary">
                                <span>Дата: ${booking.start_date} - ${booking.end_date}</span>
                                <span class="px-2 py-1 rounded text-xs ${statusClass}">${escapeHtml(booking.status_label)}</span>
                            </div>
                        </div>
                        <a href="${booking.url}" class="text-accent hover:text-accent-hover text-sm font-medium">Открыть</a>
                    </div>
                </div>`;
            });
            html += `</div></div>`;
        }
        
        if (results.zone_bookings.length > 0) {
            html += `<div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Заявки на события (${results.zone_bookings.length})</h2>
                <div class="space-y-3">`;
            results.zone_bookings.forEach(booking => {
                const statusClass = booking.status === 'confirmed' ? 'bg-success/20 text-success' : (booking.status === 'pending' ? 'bg-warning/20 text-warning' : 'bg-danger/20 text-danger');
                html += `<div class="p-4 bg-surface rounded-lg border border-surface-border hover:bg-surface-lighter transition-colors">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h3 class="font-semibold text-text-primary mb-1">${escapeHtml(booking.event_title)}</h3>
                            <p class="text-sm text-text-secondary mb-2">Зона: ${escapeHtml(booking.zone_name)} | Организация: ${escapeHtml(booking.tenant_name)}</p>
                            <div class="flex items-center gap-4 text-xs text-text-secondary">
                                <span>Дата: ${booking.start_date} - ${booking.end_date}</span>
                                <span class="px-2 py-1 rounded text-xs ${statusClass}">${escapeHtml(booking.status_label)}</span>
                            </div>
                        </div>
                        <a href="${booking.url}" class="text-accent hover:text-accent-hover text-sm font-medium">Открыть</a>
                    </div>
                </div>`;
            });
            html += `</div></div>`;
        }
        
        if (results.media.length > 0) {
            html += `<div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Медиафайлы (${results.media.length})</h2>
                <div class="space-y-3">`;
            results.media.forEach(media => {
                const statusClass = media.status_name === 'Одобрено' ? 'bg-success/20 text-success' : (media.status_name === 'На модерации' ? 'bg-warning/20 text-warning' : 'bg-danger/20 text-danger');
                html += `<div class="p-4 bg-surface rounded-lg border border-surface-border hover:bg-surface-lighter transition-colors">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h3 class="font-semibold text-text-primary mb-1">${escapeHtml(media.name)}</h3>
                            <p class="text-sm text-text-secondary mb-2">Организация: ${escapeHtml(media.tenant_name)}</p>
                            <div class="flex items-center gap-4 text-xs text-text-secondary">
                                <span>Размер: ${media.file_size_mb} МБ</span>
                                <span>Разрешение: ${media.width_px}x${media.height_px}</span>
                                <span class="px-2 py-1 rounded text-xs ${statusClass}">${escapeHtml(media.status_name)}</span>
                            </div>
                        </div>
                        <a href="${media.url}" class="text-accent hover:text-accent-hover text-sm font-medium">Открыть</a>
                    </div>
                </div>`;
            });
            html += `</div></div>`;
        }
        
        if (results.tenants.length > 0) {
            html += `<div class="bg-card rounded-xl border border-surface-border p-6">
                <h2 class="text-lg font-semibold text-text-primary mb-4">Арендаторы (${results.tenants.length})</h2>
                <div class="space-y-3">`;
            results.tenants.forEach(tenant => {
                html += `<div class="p-4 bg-surface rounded-lg border border-surface-border hover:bg-surface-lighter transition-colors">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h3 class="font-semibold text-text-primary mb-1">${escapeHtml(tenant.company_name)}</h3>
                            <p class="text-sm text-text-secondary mb-2">Контакт: ${escapeHtml(tenant.contact_person)}</p>
                            <div class="flex items-center gap-4 text-xs text-text-secondary">
                                <span>Email: ${escapeHtml(tenant.email)}</span>
                                <span>Телефон: ${escapeHtml(tenant.phone)}</span>
                            </div>
                        </div>
                        <a href="${tenant.url}" class="text-accent hover:text-accent-hover text-sm font-medium">Открыть</a>
                    </div>
                </div>`;
            });
            html += `</div></div>`;
        }
        
        if (html === '') {
            html = `<div class="bg-card rounded-xl border border-surface-border p-12 text-center">
                <svg class="w-16 h-16 text-text-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <p class="text-text-secondary">Ничего не найдено. Попробуйте изменить параметры поиска.</p>
            </div>`;
        }
        
        searchResults.innerHTML = html;
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function debounceSearch() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(performSearch, 300);
    }
    
    searchQuery.addEventListener('input', debounceSearch);
    searchType.addEventListener('change', performSearch);
    searchStatus.addEventListener('change', performSearch);
    searchDateFrom.addEventListener('change', performSearch);
    searchDateTo.addEventListener('change', performSearch);
    
    searchForm.addEventListener('submit', function(e) {
        e.preventDefault();
        clearTimeout(searchTimeout);
        performSearch();
    });
    
    @if(request()->has('q') || request()->has('type') || request()->has('status') || request()->has('date_from') || request()->has('date_to'))
    performSearch();
    @endif
})();
</script>
</div>
@endsection
