<header
    x-data="{ scrolled: false }"
    @scroll.window="scrolled = (window.pageYOffset || document.documentElement.scrollTop) > 10"
    :class="scrolled ? 'shadow-md shadow-slate-900/10 border-surface-border' : 'shadow-none'"
    class="fixed left-0 right-0 top-0 z-40 border-b border-surface-border bg-white/90 backdrop-blur-md transition-[box-shadow,border-color] duration-300 supports-[backdrop-filter]:bg-white/75"
>
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-8">
        <a href="{{ route('site.home') }}" class="group -ml-1 flex min-w-0 items-center gap-2.5 rounded-xl py-1.5 pl-1 pr-2 transition-colors hover:bg-primary-50/80">
            <x-european-logo class="h-7 w-auto shrink-0 transition-transform duration-200 group-hover:scale-[1.02]" />
            <span class="truncate text-base font-semibold tracking-tight text-primary-900">ТРЦ Европейский</span>
        </a>

        <nav class="flex items-center gap-1" aria-label="Основная навигация">
            @guest
                <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-muted hover:text-ink">
                    Войти
                </a>
                <a href="{{ route('register') }}" class="ml-1 inline-flex items-center rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-accent-hover">
                    Регистрация
                </a>
            @else
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-muted hover:text-ink">
                        Админ-панель
                    </a>
                @elseif(auth()->user()->isTenant())
                    <a href="{{ route('organization.dashboard') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-muted hover:text-ink">
                        Личный кабинет
                    </a>
                @else
                    <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-muted hover:text-ink">
                        Планирование
                    </a>
                @endif
                <form action="{{ route('logout') }}" method="POST" class="ml-1 inline">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 text-sm font-medium text-primary-700 transition-colors hover:bg-primary-50 hover:text-primary-900">
                        Выйти
                    </button>
                </form>
            @endguest
        </nav>
    </div>
</header>
