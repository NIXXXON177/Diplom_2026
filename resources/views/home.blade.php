    @extends('layouts.public')

    @section('title', 'ТРЦ «Европейский» — ИС планирования рекламы и коммерческих зон')

    @section('content')
    <section class="border-b border-surface-border bg-primary-50/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">
            <div class="max-w-4xl mx-auto text-center">
                <div class="flex justify-center mb-6">
                    <x-european-logo class="h-14 w-auto sm:h-16" />
                </div>
                <p class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold tracking-wide uppercase bg-accent/15 text-primary-700 mb-5">
                    Тема ВКР: АПРТ и управление коммерческими зонами ТРЦ
                </p>
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold tracking-tight text-ink mb-5">
                    Информационная система автоматизированного планирования рекламного трафика и управления коммерческими зонами ТРЦ
                </h1>
                <p class="text-lg sm:text-xl text-text-secondary mb-8">
                    Объединяет администрацию и арендаторов: автоматизированное планирование показов на цифровых экранах,
                    управление бронированиями коммерческих зон, модерацию роликов, платежи и аналитику.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                    @auth
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center justify-center px-7 py-3 bg-accent hover:bg-accent-hover text-white rounded-lg font-semibold transition-colors">
                                Перейти в админ-панель
                            </a>
                        @else
                            <a href="{{ route('organization.dashboard') }}" class="inline-flex items-center justify-center px-7 py-3 bg-accent hover:bg-accent-hover text-white rounded-lg font-semibold transition-colors">
                                Перейти в личный кабинет
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-7 py-3 bg-accent hover:bg-accent-hover text-white rounded-lg font-semibold transition-colors">
                            Войти в систему
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex items-center justify-center px-7 py-3 border border-primary-100 bg-white text-primary-900 hover:border-primary-500 hover:bg-primary-50 rounded-lg font-semibold transition-colors">
                            Зарегистрироваться
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <section class="py-14 bg-surface-muted">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold text-ink text-center mb-10">Для чего нужен этот сайт</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="bg-card rounded-xl border border-surface-border p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-ink mb-2">Подача заявок онлайн</h3>
                    <p class="text-text-secondary text-sm">
                        Арендаторы создают заявки на размещение рекламы и проведение мероприятий без ручной переписки и таблиц.
                    </p>
                </div>
                <div class="bg-card rounded-xl border border-surface-border p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-ink mb-2">Модерация медиаконтента</h3>
                    <p class="text-text-secondary text-sm">
                        Администратор проверяет видеофайлы, управляет статусами и указывает причины отклонения в едином интерфейсе.
                    </p>
                </div>
                <div class="bg-card rounded-xl border border-surface-border p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-ink mb-2">Планирование рекламы и коммерческих зон</h3>
                    <p class="text-text-secondary text-sm">
                        Каталог рекламных экранов и коммерческих зон с параметрами площади, тарифов и размещения для загрузки площадок ТРЦ.
                    </p>
                </div>
                <div class="bg-card rounded-xl border border-surface-border p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-ink mb-2">Прозрачные статусы</h3>
                    <p class="text-text-secondary text-sm">
                        Каждая заявка проходит понятный жизненный цикл: на рассмотрении, подтверждена, отклонена.
                    </p>
                </div>
                <div class="bg-card rounded-xl border border-surface-border p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-ink mb-2">Платежи и отчётность</h3>
                    <p class="text-text-secondary text-sm">
                        Реализован модуль платежей и формирование отчетов для контроля финансовых и операционных показателей.
                    </p>
                </div>
                <div class="bg-card rounded-xl border border-surface-border p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-ink mb-2">API и масштабирование</h3>
                    <p class="text-text-secondary text-sm">
                        REST API позволяет интегрировать систему с внешними сервисами и расширять платформу в будущем.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-14 border-y border-surface-border bg-surface">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold text-ink text-center mb-10">Как это работает</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-surface-muted rounded-xl border border-surface-border p-6">
                    <div class="text-primary-700 font-bold text-sm mb-2">ШАГ 1</div>
                    <h3 class="text-ink font-semibold mb-2">Регистрация</h3>
                    <p class="text-sm text-text-secondary">Организация регистрируется и получает доступ к личному кабинету.</p>
                </div>
                <div class="bg-surface-muted rounded-xl border border-surface-border p-6">
                    <div class="text-primary-700 font-bold text-sm mb-2">ШАГ 2</div>
                    <h3 class="text-ink font-semibold mb-2">Подача заявки</h3>
                    <p class="text-sm text-text-secondary">Пользователь загружает ролик и формирует заявку на слот рекламного трафика на экране или на коммерческую зону.</p>
                </div>
                <div class="bg-surface-muted rounded-xl border border-surface-border p-6">
                    <div class="text-primary-700 font-bold text-sm mb-2">ШАГ 3</div>
                    <h3 class="text-ink font-semibold mb-2">Проверка</h3>
                    <p class="text-sm text-text-secondary">Администратор проверяет данные и принимает решение по заявке.</p>
                </div>
                <div class="bg-surface-muted rounded-xl border border-surface-border p-6">
                    <div class="text-primary-700 font-bold text-sm mb-2">ШАГ 4</div>
                    <h3 class="text-ink font-semibold mb-2">Исполнение</h3>
                    <p class="text-sm text-text-secondary">Подтвержденные заявки переходят в работу, доступна статистика и отчеты.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-14 bg-surface-muted">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-card rounded-2xl border border-surface-border p-8 lg:p-10 text-center shadow-sm">
                <h2 class="text-2xl lg:text-3xl font-bold text-ink mb-3">Единая ИС для ТРЦ «Европейский»</h2>
                <p class="text-text-secondary max-w-3xl mx-auto mb-7">
                    Закрывает полный цикл АПРТ на цифровых носителях и учёта коммерческих зон: заявки, модерация, планирование, платежи и отчётность.
                    Снижает ручной труд и делает процессы прозрачными для администрации и контрагентов.
                </p>
                @guest
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                        <a href="{{ route('register') }}" class="inline-flex items-center justify-center px-7 py-3 bg-accent hover:bg-accent-hover text-white rounded-lg font-semibold transition-colors">
                            Начать работу
                        </a>
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-7 py-3 border border-primary-100 bg-white text-primary-900 hover:border-primary-500 hover:bg-primary-50 rounded-lg font-semibold transition-colors">
                            Уже есть аккаунт
                        </a>
                    </div>
                @else
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center justify-center px-7 py-3 bg-accent hover:bg-accent-hover text-white rounded-lg font-semibold transition-colors">
                            Открыть админ-панель
                        </a>
                    @else
                        <a href="{{ route('organization.dashboard') }}" class="inline-flex items-center justify-center px-7 py-3 bg-accent hover:bg-accent-hover text-white rounded-lg font-semibold transition-colors">
                            Открыть личный кабинет
                        </a>
                    @endif
                @endguest
            </div>
        </div>
    </section>
    @endsection
