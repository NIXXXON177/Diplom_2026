@extends('layouts.auth')

@section('title', 'Регистрация организации')

@section('auth-content')
<h1 class="mb-1 text-xl font-semibold text-ink">Регистрация</h1>
<p class="mb-6 text-sm text-ink-muted">Создайте аккаунт для доступа к системе</p>

<form action="{{ route('register') }}" method="POST" class="space-y-4">
    @csrf
    <div>
        <label for="company_name" class="mb-1 block text-sm font-medium text-ink">Название организации</label>
        <input type="text" name="company_name" id="company_name" value="{{ old('company_name') }}" required
            class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 @error('company_name') border-red-400 focus:ring-red-200 @enderror">
        @error('company_name')
            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="contact_person" class="mb-1 block text-sm font-medium text-ink">Контактное лицо</label>
            <input type="text" name="contact_person" id="contact_person" value="{{ old('contact_person') }}" required
                class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 @error('contact_person') border-red-400 focus:ring-red-200 @enderror">
            @error('contact_person')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="inn" class="mb-1 block text-sm font-medium text-ink">ИНН</label>
            <input type="text" name="inn" id="inn" value="{{ old('inn') }}" required maxlength="12"
                class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 @error('inn') border-red-400 focus:ring-red-200 @enderror">
            @error('inn')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-ink">Эл. почта</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required
                class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 @error('email') border-red-400 focus:ring-red-200 @enderror">
            @error('email')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="phone" class="mb-1 block text-sm font-medium text-ink">Телефон</label>
            <input type="tel" name="phone" id="phone" value="{{ old('phone') }}" required placeholder="+7 (___) ___-__-__"
                class="phone-mask w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 @error('phone') border-red-400 focus:ring-red-200 @enderror">
            @error('phone')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-ink">Пароль</label>
            <input type="password" name="password" id="password" required
                class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 @error('password') border-red-400 focus:ring-red-200 @enderror">
            @error('password')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block text-sm font-medium text-ink">Подтверждение пароля</label>
            <input type="password" name="password_confirmation" id="password_confirmation" required
                class="w-full rounded-lg border border-surface-border bg-white px-3 py-2 text-sm text-ink transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
        </div>
    </div>

    <div>
        <label class="flex items-start gap-2.5 cursor-pointer">
            <input type="checkbox" name="personal_data_consent" id="personal_data_consent" value="1"
                class="mt-0.5 h-4 w-4 shrink-0 rounded border-surface-border text-primary-500 focus:ring-primary-500/30 @error('personal_data_consent') border-red-400 @enderror"
                @checked(old('personal_data_consent'))>
            <span class="text-sm text-ink-muted leading-snug">
                Я даю согласие на сбор и обработку персональных данных в соответствии с Федеральным законом № 152-ФЗ «О персональных данных».
            </span>
        </label>
        @error('personal_data_consent')
            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit" class="w-full rounded-lg bg-primary-500 py-2.5 text-sm font-medium text-white transition-colors hover:bg-primary-700">
        Зарегистрироваться
    </button>
</form>

<p class="mt-4 text-center text-sm text-ink-muted">
    Уже есть аккаунт?
    <a href="{{ route('login') }}" class="font-medium text-primary-500 hover:underline">Войти</a>
</p>
@push('scripts')
<script>
document.querySelectorAll('.phone-mask').forEach(function(input) {
    function formatPhone(value) {
        var digits = value.replace(/\D/g, '');
        if (digits.length === 0) return '+7 (';
        if (digits[0] === '8' || digits[0] === '7') digits = '7' + digits.substring(1);
        if (digits[0] !== '7') digits = '7' + digits;
        var result = '+7';
        if (digits.length > 1) result += ' (' + digits.substring(1, 4);
        if (digits.length >= 4) result += ')';
        if (digits.length > 4) result += ' ' + digits.substring(4, 7);
        if (digits.length > 7) result += '-' + digits.substring(7, 9);
        if (digits.length > 9) result += '-' + digits.substring(9, 11);
        return result;
    }

    input.addEventListener('input', function(e) {
        var pos = this.selectionStart;
        var oldLen = this.value.length;
        this.value = formatPhone(this.value);
        var newLen = this.value.length;
        pos = Math.max(4, pos + (newLen - oldLen));
        this.setSelectionRange(pos, pos);
    });

    input.addEventListener('focus', function() {
        if (!this.value || this.value.length < 4) this.value = '+7 (';
    });

    input.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' && this.value.length <= 4) {
            e.preventDefault();
        }
    });
});
</script>
@endpush
@endsection
