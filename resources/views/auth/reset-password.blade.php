@extends('layouts.app')

@section('title', 'Сброс пароля')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">
        <div class="bg-card rounded-xl border border-surface-border p-8">
            <div class="text-center mb-8">
                <div class="mx-auto mb-4"><svg width="64" height="47" viewBox="0 0 48 35" fill="none" xmlns="http://www.w3.org/2000/svg" class="euro-logo mx-auto"><defs><linearGradient id="metallic-gradient" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" style="stop-color: rgb(232, 232, 232); stop-opacity: 1;"></stop><stop offset="25%" style="stop-color: rgb(255, 255, 255); stop-opacity: 1;"></stop><stop offset="50%" style="stop-color: rgb(192, 192, 192); stop-opacity: 1;"></stop><stop offset="75%" style="stop-color: rgb(255, 255, 255); stop-opacity: 1;"></stop><stop offset="100%" style="stop-color: rgb(232, 232, 232); stop-opacity: 1;"></stop></linearGradient></defs><path d="M6.209 8.589L3.731 10.185L1.729 9.569L2.191 11.172L0 12.677L2.492 12.173L2.961 13.797L4.207 11.802L7 11.186L4.97 10.563L6.209 8.589ZM10.255 4.011L9.821 5.887L7.056 7.021L9.562 7.056L9.128 8.96L11.123 7.077L13.65 7.112L12.341 5.922L14.315 4.06L11.543 5.187L10.255 4.011ZM19.978 0.959L18.739 2.919L15.953 3.507L17.969 4.144L16.716 6.125L19.229 4.536L21.273 5.18L20.776 3.556L23.268 1.974L20.468 2.562L19.978 0.959ZM29.505 0L27.51 1.855L24.969 1.792L26.278 3.003L24.262 4.879L27.09 3.766L28.413 4.991L28.833 3.066L31.661 1.946L29.092 1.89L29.505 0ZM38.514 3.878L35.644 4.438L34.377 6.461L33.873 4.788L31.003 5.341L33.565 3.752L33.068 2.107L35.133 2.779L37.681 1.204L36.428 3.199L38.514 3.878ZM43.26 7.665L40.6 7.595L38.57 9.52L38.962 7.553L36.323 7.476L39.207 6.335L39.599 4.396L40.985 5.635L43.862 4.501L41.853 6.412L43.26 7.665ZM45.36 13.006L43.197 12.278L40.579 13.916L41.86 11.837L39.704 11.116L42.644 10.549L43.911 8.498L44.464 10.206L47.404 9.646L44.807 11.27L45.36 13.006ZM44.569 19.341L43.078 18.039L40.131 19.236L42.161 17.241L40.677 15.946L43.414 16.009L45.423 14.035L45.101 16.044L47.838 16.114L44.898 17.304L44.569 19.341ZM40.558 26.306L40.012 24.486L37.002 25.032L39.662 23.366L39.116 21.56L41.314 22.33L43.96 20.671L42.672 22.813L44.877 23.59L41.86 24.143L40.558 26.306ZM33.271 32.62L33.691 30.485L30.954 30.352L33.943 29.176L34.363 27.069L35.798 28.455L38.787 27.286L36.687 29.316L38.129 30.716L35.385 30.576L33.271 32.62ZM28.595 20.881L8.4 26.957C9.989 29.127 13.923 29.834 18.543 28.455C20.7591 27.7899 22.8398 26.7376 24.689 25.347L30.45 27.041C26.9965 29.9667 22.9728 32.143 18.634 33.432C8.4 36.477 0.252 33.432 0.364 26.789C0.476 20.3 8.435 12.782 18.2 9.8C27.965 6.818 36.344 9.415 36.694 15.827C36.738 16.7375 36.6388 17.6493 36.4 18.529L28.595 20.881ZM8.225 22.183L28.602 16.009C27.069 13.713 23.002 12.978 18.298 14.413C13.594 15.848 9.646 19.005 8.225 22.183Z" fill="url(#metallic-gradient)"></path></svg></div>
                <h1 class="text-xl font-bold text-white">Сброс пароля</h1>
                <p class="text-sm text-text-muted mt-1">Введите новый пароль для вашей учётной записи</p>
            </div>

            @error('email')
                <div class="mb-4 p-3 bg-danger/10 border border-danger/30 text-danger rounded-lg text-sm">{{ $message }}</div>
            @enderror

            @error('password')
                <div class="mb-4 p-3 bg-danger/10 border border-danger/30 text-danger rounded-lg text-sm">{{ $message }}</div>
            @enderror

            <form action="{{ route('password.update') }}" method="POST" class="space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                
                <div>
                    <label for="email" class="block text-sm font-medium text-text-primary mb-1">Эл. почта</label>
                    <input type="email" name="email" id="email" value="{{ $email ?? old('email') }}" required autofocus
                        class="w-full px-4 py-2.5 bg-input-bg border border-input-border text-text-primary rounded-lg focus:ring-2 focus:ring-accent focus:border-accent">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-text-primary mb-1">Новый пароль</label>
                    <input type="password" name="password" id="password" required minlength="6"
                        class="w-full px-4 py-2.5 bg-input-bg border border-input-border text-text-primary rounded-lg focus:ring-2 focus:ring-accent focus:border-accent">
                    <p class="mt-1 text-xs text-text-muted">Минимум 6 символов</p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-text-primary mb-1">Подтвердите пароль</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required minlength="6"
                        class="w-full px-4 py-2.5 bg-input-bg border border-input-border text-text-primary rounded-lg focus:ring-2 focus:ring-accent focus:border-accent">
                </div>

                <button type="submit" class="w-full py-2.5 bg-accent hover:bg-accent-hover text-white font-medium rounded-lg transition-colors">
                    Сбросить пароль
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-text-secondary">
                <a href="{{ route('login') }}" class="text-accent hover:text-accent-hover font-medium">← Вернуться к входу</a>
            </p>
        </div>
    </div>
</div>
@endsection
