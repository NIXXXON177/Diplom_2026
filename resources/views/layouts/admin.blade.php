<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    @include('partials.head-desktop-only')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Админ-панель') — {{ config('app.name') }}</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 35'><path d='M6.209 8.589L3.731 10.185L1.729 9.569L2.191 11.172L0 12.677L2.492 12.173L2.961 13.797L4.207 11.802L7 11.186L4.97 10.563L6.209 8.589ZM10.255 4.011L9.821 5.887L7.056 7.021L9.562 7.056L9.128 8.96L11.123 7.077L13.65 7.112L12.341 5.922L14.315 4.06L11.543 5.187L10.255 4.011ZM19.978 0.959L18.739 2.919L15.953 3.507L17.969 4.144L16.716 6.125L19.229 4.536L21.273 5.18L20.776 3.556L23.268 1.974L20.468 2.562L19.978 0.959ZM29.505 0L27.51 1.855L24.969 1.792L26.278 3.003L24.262 4.879L27.09 3.766L28.413 4.991L28.833 3.066L31.661 1.946L29.092 1.89L29.505 0ZM38.514 3.878L35.644 4.438L34.377 6.461L33.873 4.788L31.003 5.341L33.565 3.752L33.068 2.107L35.133 2.779L37.681 1.204L36.428 3.199L38.514 3.878ZM43.26 7.665L40.6 7.595L38.57 9.52L38.962 7.553L36.323 7.476L39.207 6.335L39.599 4.396L40.985 5.635L43.862 4.501L41.853 6.412L43.26 7.665ZM45.36 13.006L43.197 12.278L40.579 13.916L41.86 11.837L39.704 11.116L42.644 10.549L43.911 8.498L44.464 10.206L47.404 9.646L44.807 11.27L45.36 13.006ZM44.569 19.341L43.078 18.039L40.131 19.236L42.161 17.241L40.677 15.946L43.414 16.009L45.423 14.035L45.101 16.044L47.838 16.114L44.898 17.304L44.569 19.341ZM40.558 26.306L40.012 24.486L37.002 25.032L39.662 23.366L39.116 21.56L41.314 22.33L43.96 20.671L42.672 22.813L44.877 23.59L41.86 24.143L40.558 26.306ZM33.271 32.62L33.691 30.485L30.954 30.352L33.943 29.176L34.363 27.069L35.798 28.455L38.787 27.286L36.687 29.316L38.129 30.716L35.385 30.576L33.271 32.62ZM28.595 20.881L8.4 26.957C9.989 29.127 13.923 29.834 18.543 28.455C20.7591 27.7899 22.8398 26.7376 24.689 25.347L30.45 27.041C26.9965 29.9667 22.9728 32.143 18.634 33.432C8.4 36.477 0.252 33.432 0.364 26.789C0.476 20.3 8.435 12.782 18.2 9.8C27.965 6.818 36.344 9.415 36.694 15.827C36.738 16.7375 36.6388 17.6493 36.4 18.529L28.595 20.881ZM8.225 22.183L28.602 16.009C27.069 13.713 23.002 12.978 18.298 14.413C13.594 15.848 9.646 19.005 8.225 22.183Z' fill='%23C0C0C0'/></svg>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet" />
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface font-sans antialiased text-text-primary">
    <div class="min-h-screen flex">
        <aside id="sidebar" class="w-64 shrink-0 bg-primary-900 border-r border-primary-700 text-white flex flex-col">
            <div class="flex items-center gap-3 px-6 h-16 border-b border-white/10 flex-shrink-0">
                <svg width="48" height="35" viewBox="0 0 48 35" fill="none" xmlns="http://www.w3.org/2000/svg" class="euro-logo"><defs><linearGradient id="metallic-gradient" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" style="stop-color: rgb(232, 232, 232); stop-opacity: 1;"></stop><stop offset="25%" style="stop-color: rgb(255, 255, 255); stop-opacity: 1;"></stop><stop offset="50%" style="stop-color: rgb(192, 192, 192); stop-opacity: 1;"></stop><stop offset="75%" style="stop-color: rgb(255, 255, 255); stop-opacity: 1;"></stop><stop offset="100%" style="stop-color: rgb(232, 232, 232); stop-opacity: 1;"></stop></linearGradient></defs><path d="M6.209 8.589L3.731 10.185L1.729 9.569L2.191 11.172L0 12.677L2.492 12.173L2.961 13.797L4.207 11.802L7 11.186L4.97 10.563L6.209 8.589ZM10.255 4.011L9.821 5.887L7.056 7.021L9.562 7.056L9.128 8.96L11.123 7.077L13.65 7.112L12.341 5.922L14.315 4.06L11.543 5.187L10.255 4.011ZM19.978 0.959L18.739 2.919L15.953 3.507L17.969 4.144L16.716 6.125L19.229 4.536L21.273 5.18L20.776 3.556L23.268 1.974L20.468 2.562L19.978 0.959ZM29.505 0L27.51 1.855L24.969 1.792L26.278 3.003L24.262 4.879L27.09 3.766L28.413 4.991L28.833 3.066L31.661 1.946L29.092 1.89L29.505 0ZM38.514 3.878L35.644 4.438L34.377 6.461L33.873 4.788L31.003 5.341L33.565 3.752L33.068 2.107L35.133 2.779L37.681 1.204L36.428 3.199L38.514 3.878ZM43.26 7.665L40.6 7.595L38.57 9.52L38.962 7.553L36.323 7.476L39.207 6.335L39.599 4.396L40.985 5.635L43.862 4.501L41.853 6.412L43.26 7.665ZM45.36 13.006L43.197 12.278L40.579 13.916L41.86 11.837L39.704 11.116L42.644 10.549L43.911 8.498L44.464 10.206L47.404 9.646L44.807 11.27L45.36 13.006ZM44.569 19.341L43.078 18.039L40.131 19.236L42.161 17.241L40.677 15.946L43.414 16.009L45.423 14.035L45.101 16.044L47.838 16.114L44.898 17.304L44.569 19.341ZM40.558 26.306L40.012 24.486L37.002 25.032L39.662 23.366L39.116 21.56L41.314 22.33L43.96 20.671L42.672 22.813L44.877 23.59L41.86 24.143L40.558 26.306ZM33.271 32.62L33.691 30.485L30.954 30.352L33.943 29.176L34.363 27.069L35.798 28.455L38.787 27.286L36.687 29.316L38.129 30.716L35.385 30.576L33.271 32.62ZM28.595 20.881L8.4 26.957C9.989 29.127 13.923 29.834 18.543 28.455C20.7591 27.7899 22.8398 26.7376 24.689 25.347L30.45 27.041C26.9965 29.9667 22.9728 32.143 18.634 33.432C8.4 36.477 0.252 33.432 0.364 26.789C0.476 20.3 8.435 12.782 18.2 9.8C27.965 6.818 36.344 9.415 36.694 15.827C36.738 16.7375 36.6388 17.6493 36.4 18.529L28.595 20.881ZM8.225 22.183L28.602 16.009C27.069 13.713 23.002 12.978 18.298 14.413C13.594 15.848 9.646 19.005 8.225 22.183Z" fill="url(#metallic-gradient)"></path></svg>
                <div>
                    <div class="font-bold text-sm text-white">ЕВРОПЕЙСКИЙ</div>
                    <div class="text-[10px] text-slate-300">АПРТ и коммерческие зоны</div>
                </div>
            </div>

            <nav class="js-system-sidebar-nav px-3 py-4 space-y-1 flex-1 overflow-y-auto">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1"/></svg>
                    Панель управления
                </a>
                <a href="{{ route('admin.events.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.events.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    Мероприятия
                </a>
                <a href="{{ route('admin.screens.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.screens.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    Рекламные экраны
                </a>
                <a href="{{ route('admin.map.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.map.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 18 6-12M3 6l6-2 6 2 6-2v14l-6 2-6-2-6 2z"/></svg>
                    Интерактивная карта
                </a>
                <a href="{{ route('admin.media.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.media.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    Медиафайлы
                </a>
                <a href="{{ route('admin.screen-bookings.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.screen-bookings.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    План рекламного трафика
                </a>
                <a href="{{ route('admin.playlists.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.playlists.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    Плейлисты и эфир
                </a>
                <a href="{{ route('admin.zone-bookings.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.zone-bookings.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Коммерческие зоны
                </a>
                <a href="{{ route('admin.tenants.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.tenants.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    Арендаторы
                </a>
                <div class="pt-4 mt-4 border-t border-white/10">
                    <div class="px-3 mb-2 text-xs font-semibold text-slate-400 uppercase tracking-wider">Аналитика</div>
                    <a href="{{ route('admin.analytics.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.analytics.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        Аналитика
                    </a>
                    <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.reports.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Отчеты
                    </a>
                </div>
                <div class="pt-4 mt-4 border-t border-white/10">
                    <div class="px-3 mb-2 text-xs font-semibold text-slate-400 uppercase tracking-wider">Финансы</div>
                    <a href="{{ route('admin.payments.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.payments.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Платежи
                    </a>
                </div>
                <div class="pt-4 mt-4 border-t border-white/10">
                    <div class="px-3 mb-2 text-xs font-semibold text-slate-400 uppercase tracking-wider">Система</div>
                    <a href="{{ route('admin.activity-log.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.activity-log.*') ? 'bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        История изменений
                    </a>
                </div>
            </nav>

            <div class="px-3 py-4 border-t border-white/10 flex-shrink-0">
                <div class="flex items-center gap-3 px-3 mb-3">
                    <div class="w-8 h-8 bg-white/15 rounded-full flex items-center justify-center text-sm font-medium text-white">{{ mb_substr(auth()->user()->name ?? 'A', 0, 1) }}</div>
                    <div class="text-sm min-w-0">
                        <div class="font-medium text-white truncate">{{ auth()->user()->name ?? 'Администратор' }}</div>
                        <div class="text-xs text-slate-300 truncate">{{ auth()->user()->email ?? '' }}</div>
                    </div>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-slate-200 hover:bg-white/10 hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        Выйти
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex h-16 items-center gap-4 border-b border-surface-border bg-surface px-8">
                <h1 class="text-lg font-semibold text-text-primary">@yield('page-title', 'Админ-панель')</h1>
            </header>

            <main class="flex-1 p-8">
                @yield('content')
            </main>

            <footer class="border-t border-surface-border px-8 py-4">
                <span class="text-xs text-text-muted">&copy; {{ date('Y') }} {{ config('app.name') }}</span>
            </footer>
        </div>
    </div>

    <script>
        @if(session('success'))
        if (window.toastManager) {
            window.toastManager.success('{{ session('success') }}');
        }
        @endif

        @if(session('error'))
        if (window.toastManager) {
            window.toastManager.error('{{ session('error') }}');
        }
        @endif

        @if(session('warning'))
        if (window.toastManager) {
            window.toastManager.warning('{{ session('warning') }}');
        }
        @endif

        @if(session('info'))
        if (window.toastManager) {
            window.toastManager.info('{{ session('info') }}');
        }
        @endif

        @if($errors->any())
        if (window.toastManager) {
            const errorMessages = @json($errors->all());
            errorMessages.forEach(msg => {
                window.toastManager.error(msg);
            });
        }
        @endif
    </script>
    <div id="siteModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
        <div id="siteModalOverlay" class="absolute inset-0 bg-black/60"></div>
        <div class="relative bg-card rounded-xl border border-surface-border shadow-xl max-w-sm w-full p-6 animate-fade-in">
            <div id="siteModalIcon" class="mx-auto mb-4 w-12 h-12 rounded-full flex items-center justify-center"></div>
            <h3 id="siteModalTitle" class="text-center text-lg font-semibold text-text-primary mb-2"></h3>
            <p id="siteModalMessage" class="text-center text-sm text-text-secondary mb-6"></p>
            <div id="siteModalActions" class="flex gap-3 justify-center"></div>
        </div>
    </div>

    <script>
    function siteAlert(message, type = 'info') {
        return new Promise(resolve => {
            const modal = document.getElementById('siteModal');
            const icon = document.getElementById('siteModalIcon');
            const title = document.getElementById('siteModalTitle');
            const msg = document.getElementById('siteModalMessage');
            const actions = document.getElementById('siteModalActions');

            const config = {
                error: { title: 'Ошибка', color: 'danger', svg: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>' },
                success: { title: 'Успешно', color: 'success', svg: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>' },
                warning: { title: 'Внимание', color: 'warning', svg: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>' },
                info: { title: 'Информация', color: 'accent', svg: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>' },
            }[type] || { title: 'Информация', color: 'accent', svg: '' };

            icon.className = `mx-auto mb-4 w-12 h-12 rounded-full flex items-center justify-center bg-${config.color}/20`;
            icon.innerHTML = `<svg class="w-6 h-6 text-${config.color}" fill="none" stroke="currentColor" viewBox="0 0 24 24">${config.svg}</svg>`;
            title.textContent = config.title;
            msg.textContent = message;
            actions.innerHTML = `<button class="px-6 py-2 bg-accent text-white rounded-lg text-sm font-medium hover:bg-accent-hover transition-colors" id="siteModalOk">Понятно</button>`;

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); resolve(); };
            document.getElementById('siteModalOk').addEventListener('click', close);
            document.getElementById('siteModalOverlay').addEventListener('click', close);
        });
    }

    function siteConfirm(message, confirmText = 'Да', cancelText = 'Отмена') {
        return new Promise(resolve => {
            const modal = document.getElementById('siteModal');
            const icon = document.getElementById('siteModalIcon');
            const title = document.getElementById('siteModalTitle');
            const msg = document.getElementById('siteModalMessage');
            const actions = document.getElementById('siteModalActions');

            icon.className = 'mx-auto mb-4 w-12 h-12 rounded-full flex items-center justify-center bg-warning/20';
            icon.innerHTML = '<svg class="w-6 h-6 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
            title.textContent = 'Подтверждение';
            msg.textContent = message;
            actions.innerHTML = `<button class="px-5 py-2 bg-surface-lighter text-text-primary rounded-lg text-sm font-medium hover:bg-surface-border transition-colors" id="siteModalCancel">${cancelText}</button>
                <button class="px-5 py-2 bg-danger text-white rounded-lg text-sm font-medium hover:bg-danger/80 transition-colors" id="siteModalConfirm">${confirmText}</button>`;

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            const close = (val) => { modal.classList.add('hidden'); modal.classList.remove('flex'); resolve(val); };
            document.getElementById('siteModalConfirm').addEventListener('click', () => close(true));
            document.getElementById('siteModalCancel').addEventListener('click', () => close(false));
            document.getElementById('siteModalOverlay').addEventListener('click', () => close(false));
        });
    }
    </script>
    @stack('scripts')
</body>
</html>
