@extends('layouts.auth')

@section('title', 'Вход — админ-панель')

@section('auth-content')
    <h1 class="mb-1 text-xl font-semibold text-ink">Вход в админ-панель</h1>
    <p class="mb-6 text-sm text-ink-muted">Учётная запись сотрудника ТРЦ «Европейский»</p>

    <form action="{{ route('admin.login') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-ink">Эл. почта</label>
            <input
                type="email"
                name="email"
                id="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 @error('email') border-red-400 focus:ring-red-200 @enderror"
            >
            @error('email')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-ink">Пароль</label>
            <input
                type="password"
                name="password"
                id="password"
                required
                autocomplete="current-password"
                class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 @error('password') border-red-400 focus:ring-red-200 @enderror"
            >
            @error('password')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex items-center">
            <label for="remember" class="flex cursor-pointer items-center text-sm text-ink-muted">
                <input
                    type="checkbox"
                    name="remember"
                    id="remember"
                    class="h-4 w-4 rounded border-surface-border text-primary-500 focus:ring-primary-500/30"
                >
                <span class="ml-2">Запомнить меня</span>
            </label>
        </div>
        <button type="submit" class="w-full rounded-lg bg-primary-500 py-2.5 text-sm font-medium text-white transition-colors hover:bg-primary-700">
            Войти
        </button>
    </form>

    <div class="mt-6 border-t border-surface-border pt-6 text-center">
        <a href="{{ route('login') }}" class="text-sm font-medium text-primary-500 hover:underline">
            Войти как арендатор &rarr;
        </a>
    </div>
@endsection
