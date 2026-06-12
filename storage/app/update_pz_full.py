"""Полная перестройка гл. 2 и приложений пояснительной записки."""

from __future__ import annotations

import shutil
from pathlib import Path

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.shared import Cm
from docx.text.paragraph import Paragraph

from docx_helpers import format_table_caption, populate_paragraph_text, set_body_run_font, set_run_font

ROOT = Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom")
DOCX = max(
    (
        p
        for p in ROOT.glob("*.docx")
        if "pre_" not in p.name and "backup" not in p.name
    ),
    key=lambda p: p.stat().st_mtime,
)
SCREENSHOTS = ROOT / "screenshots"
BACKUP = ROOT / "Объяснительная_записка_pre_restruct.docx"

IMG = {
    "org": SCREENSHOTS / "fig13-organization.png",
    "admin": SCREENSHOTS / "fig14-admin.png",
    "operator": SCREENSHOTS / "fig15-operator.png",
    "map": SCREENSHOTS / "fig16-map.png",
}


def insert_paragraph_after(paragraph: Paragraph, text: str = "", style: str | None = None) -> Paragraph:
    new_p = OxmlElement("w:p")
    paragraph._p.addnext(new_p)
    new_para = Paragraph(new_p, paragraph._parent)
    if style:
        new_para.style = style
    if text:
        if "`" in text:
            populate_paragraph_text(new_para, text)
        else:
            run = new_para.add_run(text)
            set_body_run_font(run)
    return new_para


def delete_paragraph(paragraph: Paragraph) -> None:
    paragraph._element.getparent().remove(paragraph._element)


def add_normal(after: Paragraph, text: str) -> Paragraph:
    return insert_paragraph_after(after, text, "Normal")


def add_list(after: Paragraph, text: str) -> Paragraph:
    return insert_paragraph_after(after, text, "List Paragraph")


def add_heading3(after: Paragraph, text: str) -> Paragraph:
    return insert_paragraph_after(after, text, "Heading 3")


def add_centered(after: Paragraph, text: str) -> Paragraph:
    p = insert_paragraph_after(after, text, "Normal")
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    return p


def add_image(after: Paragraph, path: Path, width_cm: float = 14.5) -> Paragraph:
    p = insert_paragraph_after(after, "", "Normal")
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.add_run().add_picture(str(path), width=Cm(width_cm))
    return p


def add_table_caption(after: Paragraph, caption: str) -> Paragraph:
    p = insert_paragraph_after(after, caption, "Normal")
    format_table_caption(p)
    return p


def add_table_after(after: Paragraph, headers: list[str], rows: list[list[str]]) -> Paragraph:
    doc = after.part.document
    table = doc.add_table(rows=1, cols=len(headers))
    table.style = "Table Grid"
    for i, h in enumerate(headers):
        table.rows[0].cells[i].text = h
    for row in rows:
        cells = table.add_row().cells
        for i, val in enumerate(row):
            cells[i].text = val
    tbl, p = table._tbl, after._p
    p.addnext(tbl)
    after_tbl = Paragraph(OxmlElement("w:p"), after._parent)
    tbl.addnext(after_tbl._p)
    return after_tbl


def add_table_with_caption(
    after: Paragraph,
    caption: str,
    headers: list[str],
    rows: list[list[str]],
) -> Paragraph:
    cap = add_table_caption(after, caption)
    return add_table_after(cap, headers, rows)


def find_para(doc: Document, text: str) -> int | None:
    for i, p in enumerate(doc.paragraphs):
        if p.text.strip() == text:
            return i
    return None


def delete_between(doc: Document, start_exclusive: int, end_exclusive: int) -> None:
    for i in range(end_exclusive - 1, start_exclusive, -1):
        delete_paragraph(doc.paragraphs[i])


def build_section_21(anchor: Paragraph) -> Paragraph:
    a = add_normal(
        anchor,
        "В проектной части первым этапом зафиксированы формальные модели и проектные решения "
        "на уровне данных и архитектуры. Ниже приведены диаграммы IDEF0, IDEF1X, DFD и UML, "
        "затем — описание базы данных и многослойной архитектуры «клиент – сервер – СУБД».",
    )
    a = add_normal(
        a,
        "Для целостного описания системы построен комплекс формальных моделей: функциональная модель "
        "в нотации IDEF0, логическая модель данных в нотации IDEF1X, диаграмма потоков данных (DFD), "
        "а также объектные модели UML. Модели отражают состав функций, потоки данных, структуру "
        "программных классов и сценарии взаимодействия пользователей с ИС АПРТ.",
    )
    a = add_normal(
        a,
        "Контекстная диаграмма IDEF0 (рисунок 6) определяет систему как единую функцию A0, "
        "преобразующую заявки арендаторов, видеоролики и данные об экранах и зонах в плейлисты, "
        "расписание, отчётность и счета.",
    )
    a = add_image(a, ROOT / "screenshots" / "idef0_context.png", 15)
    a = add_centered(a, "Рисунок 6 – Контекстная диаграмма IDEF0 (A-0)")
    a = add_normal(
        a,
        "Декомпозиция функции A0 (рисунок 7) выделяет модерацию контента, обработку заявок, "
        "формирование плейлистов и расписания, учёт показов и отчётность.",
    )
    a = add_image(a, ROOT / "screenshots" / "idef0_a0.png", 15)
    a = add_centered(a, "Рисунок 7 – Декомпозиция A0 в нотации IDEF0")
    a = add_normal(
        a,
        "Логическая модель данных в нотации IDEF1X (рисунок 8) показывает сущности, ключи и связи. "
        "Физическая ER-схема приведена в приложении А.",
    )
    a = add_image(a, ROOT / "screenshots" / "idef1x_data.png", 15)
    a = add_centered(a, "Рисунок 8 – Логическая модель данных (IDEF1X)")
    a = add_normal(
        a,
        "Диаграмма потоков данных уровня 0 (рисунок 9) описывает движение данных между арендатором, "
        "оператором, администратором, смежной системой подготовки контента и хранилищами ИС.",
    )
    a = add_image(a, ROOT / "screenshots" / "dfd_level0.png", 15)
    a = add_centered(a, "Рисунок 9 – Диаграмма потоков данных (DFD, уровень 0)")
    a = add_normal(
        a,
        "Диаграмма классов (рисунок 10) отражает основные Eloquent-модели и связи между ними.",
    )
    a = add_image(a, ROOT / "screenshots" / "class_diagram.png", 15)
    a = add_centered(a, "Рисунок 10 – Диаграмма классов (UML)")
    a = add_normal(
        a,
        "Диаграмма последовательности (рисунок 11) показывает обработку заявки на экран: "
        "проверку ёмкости, подтверждение и синхронизацию плейлиста.",
    )
    a = add_image(a, ROOT / "screenshots" / "sequence_booking.png", 15)
    a = add_centered(a, "Рисунок 11 – Диаграмма последовательности (UML)")
    a = add_normal(
        a,
        "Диаграмма вариантов использования (рисунок 12) обобщает функции системы в разрезе ролей.",
    )
    a = add_image(a, ROOT / "screenshots" / "usecase.png", 15)
    a = add_centered(a, "Рисунок 12 – Диаграмма вариантов использования (Use Case)")

    a = add_normal(
        a,
        "Схема базы данных формируется миграциями Laravel. Основные таблицы системы перечислены "
        "в таблице 10. Связи обеспечивают сквозной учёт от видеоролика и заявки до плейлиста, "
        "расписания и журнала показов.",
    )
    a = add_table_with_caption(
        a,
        "Таблица 10 – Основные таблицы базы данных",
        ["Таблица", "Назначение"],
        [
            ["users, roles, tenants", "Пользователи и арендаторы"],
            ["screens", "Экраны: этаж, zone_name, разрешение, map_x/map_y"],
            ["commercial_zones", "Коммерческие зоны для мероприятий"],
            ["videos", "Видеоролики и модерация (модель MediaFile)"],
            ["screen_bookings, zone_bookings", "Заявки на эфир и зоны"],
            ["playlists, playlist_items, schedules", "Состав эфира и расписание"],
            ["traffic_logs, payments", "Журнал показов и платежи"],
        ],
    )

    a = add_normal(
        a,
        "Роли задаются таблицей roles: admin, tenant, operator. Разграничение доступа выполняется "
        "middleware и маршрутами. Арендатор инициирует заявки, администратор проводит модерацию "
        "и согласование, оператор формирует плейлисты и расписание после подтверждения заявок.",
    )
    a = add_table_with_caption(
        a,
        "Таблица 7 – Роли и контуры системы",
        ["Роль", "Middleware", "URL-префикс", "Основные разделы"],
        [
            ["Администратор", "admin", "/admin", "Медиа, заявки, экраны, отчёты"],
            ["Оператор", "internal.staff", "/dashboard, /map", "Плейлисты, расписание, журнал"],
            ["Арендатор", "organization", "/organization", "Заявки, платежи"],
        ],
    )
    a = add_normal(
        a,
        "Соответствие ключевых функций маршрутам web-приложения приведено в таблице 8.",
    )
    a = add_table_with_caption(
        a,
        "Таблица 8 – Соответствие функций и маршрутов (фрагмент)",
        ["Функция", "Маршрут", "Роль"],
        [
            ["Модерация видео", "/admin/media", "admin"],
            ["Заявки на экран", "/admin/screen-bookings", "admin"],
            ["Плейлисты", "/playlists", "operator"],
            ["Карта", "/map, /admin/map", "operator, admin"],
            ["Заявка арендатора", "/organization/ad-requests", "tenant"],
        ],
    )
    a = add_normal(a, "Принята многослойная архитектура «клиент – сервер – СУБД» (рисунок 5).")
    a = add_image(a, ROOT / "screenshots" / "arch_clientserver.png", 14)
    a = add_centered(a, "Рисунок 5 – Архитектура «клиент – сервер – СУБД»")
    a = add_normal(
        a,
        "Уровни: браузер; Nginx и PHP-FPM; Laravel (контроллеры, сервисы, Eloquent); СУБД "
        "(SQLite в демонстрационной среде, MySQL в промышленной). Каталоги app/Http/Controllers, "
        "app/Models, app/Services, database/migrations, routes/web.php и routes/api.php образуют "
        "серверное ядро; представление вынесено в resources/views и public/js.",
    )
    a = add_normal(
        a,
        "Основные сценарии использования системы обобщены в таблице 9.",
    )
    a = add_table_with_caption(
        a,
        "Таблица 9 – Основные сценарии использования",
        ["№", "Сценарий", "Участники"],
        [
            ["1", "Регистрация арендатора", "Арендатор"],
            ["2", "Модерация видео", "Арендатор, админ"],
            ["3", "Заявка на экран", "Арендатор, админ"],
            ["4", "Плейлист и расписание", "Оператор"],
            ["5", "Журнал показов", "Оператор"],
            ["6", "Карта экранов", "Оператор, админ"],
            ["7", "Заявка на зону", "Арендатор, админ"],
            ["8", "API-запрос с токеном", "Внешний клиент"],
        ],
    )
    a = add_normal(
        a,
        "REST API оформлен с префиксом /api/v1 и авторизацией Laravel Sanctum. Ресурсы events, "
        "screens, screen-bookings, zone-bookings, media, analytics и payments доступны по Bearer-токену. "
        "Подробности программной реализации API и маршрутов приведены в приложении В.",
    )
    return a


def build_section_22(anchor: Paragraph) -> Paragraph:
    a = add_normal(
        anchor,
        "После проектирования моделей и архитектуры выполнена разработка пользовательского интерфейса. "
        "Интерфейс ИС АПРТ — это три изолированных web-контура с общими принципами оформления, "
        "но разными наборами функций и пунктов меню. Пользователь работает через браузер; "
        "страницы формируются на сервере, поэтому каждый экран соответствует конкретному маршруту "
        "и роли.",
    )
    a = add_normal(
        a,
        "Общие принципы построения интерфейса: фиксированная боковая панель навигации слева, "
        "заголовок текущего раздела в рабочей области, табличное представление реестров заявок "
        "и медиа, карточки быстрых действий на страницах обзора, цветовые индикаторы статусов "
        "(«Одобрено», «На модерации», «Отклонено», «Ожидание»). Минимальная ширина макета — 1280 px; "
        "интерфейс рассчитан на настольные рабочие места сотрудников ТРЦ и представителей арендаторов.",
    )
    a = add_normal(
        a,
        "Цветовая схема построена на оттенках синего (#2c5f8a) для навигации и акцентных кнопок, "
        "нейтральных поверхностях для таблиц и карточек, семантических цветах для статусов. "
        "Шрифт Inter обеспечивает единообразие заголовков и табличных данных.",
    )
    a = add_normal(
        a,
        "Кабинет арендатора (/organization) предназначен для подачи заявок и контроля их статуса. "
        "В боковом меню доступны обзор, поиск, заявки на рекламный трафик, заявки на мероприятия "
        "и платежи. На странице обзора выводятся последние заявки на экраны и зоны, кнопки создания "
        "новых заявок и переход к деталям. Арендатор не редактирует плейлисты и расписание.",
    )
    a = add_image(a, IMG["org"])
    a = add_centered(a, "Рисунок 13 – Личный кабинет арендатора (раздел «Обзор»)")

    a = add_normal(
        a,
        "Рабочее место оператора (/dashboard, /screens, /playlists, /schedules, /logs, /map) "
        "используется после согласования заявок. Оператор просматривает справочники экранов и зон, "
        "формирует плейлисты, настраивает расписание, ведёт журнал показов, импортирует одобренные "
        "ролики из служебной папки и размещает экраны на интерактивной карте. Статусы заявок "
        "оператор не меняет.",
    )
    a = add_image(a, IMG["operator"])
    a = add_centered(a, "Рисунок 14 – Рабочее место оператора (раздел «Обзор»)")

    a = add_normal(
        a,
        "Панель администратора (/admin) объединяет модерацию медиа, согласование заявок на экраны "
        "и зоны, управление справочниками, аналитику, отчёты, платежи и журнал действий пользователей. "
        "Рабочий стол содержит карточки перехода к плейлистам, матрице эфира, плану трафика и карте, "
        "а также блоки «Ожидают решения» и «Монтаж: ждут обновления».",
    )
    a = add_image(a, IMG["admin"])
    a = add_centered(a, "Рисунок 15 – Панель администратора (рабочий стол)")

    a = add_normal(
        a,
        "Интерактивная карта (/map) отображает SVG-планы этажей 0–7, переключатель этажа, "
        "легенду зон и маркеры экранов. Поддерживаются масштабирование и перемещение схемы (Panzoom), "
        "выбор экрана и сохранение координат map_x/map_y. Карта доступна оператору и администратору.",
    )
    a = add_image(a, IMG["map"])
    a = add_centered(a, "Рисунок 16 – Интерактивная карта ТРЦ «Европейский»")

    a = add_normal(
        a,
        "Переход по URL чужого контура блокируется middleware (HTTP 403). Пошаговые инструкции "
        "для всех ролей — вход, создание заявок, модерация, работа с плейлистами — приведены "
        "в приложении Б (руководство пользователя).",
    )
    return a


def build_section_23(anchor: Paragraph) -> Paragraph:
    a = add_normal(
        anchor,
        "Клиентская часть реализована как серверный рендеринг Blade с подключением Tailwind CSS v4, "
        "Alpine.js и сборкой Vite. HTML страниц формируется на сервере; клиентские скрипты "
        "дополняют интерфейс там, где нужна интерактивность без полноценного SPA.",
    )
    a = add_normal(a, "Клиентская часть решает следующие задачи:")
    for item in [
        "отображение данных предметной области в таблицах, формах и карточках;",
        "навигация по ролевым layout-шаблонам;",
        "отправка форм с CSRF-защитой Laravel;",
        "работа карты ТРЦ и AJAX-сохранение координат экранов;",
        "подключение стилей и скриптов через @vite.",
    ]:
        a = add_list(a, item)

    a = add_normal(
        a,
        "Представление сосредоточено в resources/views/. Для каждой аудитории используется "
        "собственный layout: organization.blade.php, admin.blade.php, app.blade.php. "
        "Общие фрагменты вынесены в components/ и partials/. Структура каталогов приведена в таблице ниже.",
    )
    a = add_table_with_caption(
        a,
        "Таблица – Структура клиентских ресурсов представления",
        ["Каталог / файл", "Назначение"],
        [
            ["layouts/organization.blade.php", "Каркас личного кабинета арендатора"],
            ["layouts/admin.blade.php", "Каркас панели администратора"],
            ["layouts/app.blade.php", "Каркас рабочего места оператора"],
            ["layouts/auth.blade.php, layouts/public.blade.php", "Страницы входа и публичные разделы"],
            ["organization/*", "Обзор, заявки на эфир и зоны, платежи, поиск"],
            ["admin/*", "Модерация, согласования, отчёты, аналитика, карта"],
            ["app/*", "Экраны, зоны, видео, плейлисты, расписание, журнал"],
            ["map/partials/*", "SVG-планы этажей и компонент интерактивной карты"],
            ["components/, partials/", "Переиспользуемые фрагменты UI (таблицы, формы, уведомления)"],
            ["resources/css/app.css", "Глобальные стили Tailwind CSS v4, тема и цветовые токены"],
            ["resources/js/app.js", "Точка входа Vite; подключение клиентских модулей"],
            ["public/js/map.js", "Логика карты: Panzoom, выбор этажа, сохранение координат экрана"],
        ],
    )

    a = add_normal(
        a,
        "Связь интерфейса с сервером выполняется через маршруты web.php: GET-запросы возвращают "
        "Blade-шаблоны с данными из контроллеров; POST/PATCH/DELETE обрабатывают действия пользователя "
        "и выполняют redirect или JSON-ответ (карта). Контроллеры Organization/* обслуживают арендатора, "
        "Admin/* — администратора, InternalToolController и MapController — оператора.",
    )
    a = add_normal(
        a,
        "Модуль public/js/map.js инициализируется функцией mallMapPage: получает JSON с экранами "
        "и зонами от MapController::mapViewData(), отображает маркеры на SVG-плане, "
        "отправляет PATCH /screens/{id}/position при перемещении маркера. "
        "Валидация координат и этажа выполняется на сервере (Admin\\ScreenController::updatePosition).",
    )
    a = add_normal(
        a,
        "Формы заявок и модерации используют директиву @csrf, правила валидации в контроллерах "
        "и вывод ошибок в Blade через @error. Статусы и справочники подставляются из Eloquent-моделей; "
        "форматирование дат и nullable-полей — через helpers present() и present_date().",
    )
    a = add_normal(
        a,
        "Сборка фронтенда: npm run dev (Vite HMR) в разработке, npm run build — для production. "
        "Команда composer run dev одновременно запускает сервер Laravel, queue worker, pail и Vite. "
        "Структура каталогов app/, маршруты, миграции и фрагменты кода описаны в приложении В "
        "(руководство программиста).",
    )
    return a


ROUTES_LISTING = """// Личный кабинет арендатора (organization)
Route::prefix('organization')->middleware(['auth', 'organization'])
->name('organization.')->group(function () {
Route::get('/', OrgDashboardController::class)->name('dashboard');
Route::get('ad-requests', [OrgAdRequestController::class, 'index'])
->name('ad-requests.index');
Route::post('ad-requests', [OrgAdRequestController::class, 'store'])
->name('ad-requests.store');
Route::get('payments', [OrgPaymentController::class, 'index'])
->name('payments.index');
});

// Инструменты внутреннего персонала (admin | operator)
Route::middleware(['auth', 'internal.staff'])->group(function () {
Route::get('/dashboard', [InternalToolController::class, 'dashboard'])
->name('dashboard');
Route::get('/map', [MapController::class, 'index'])->name('map.index');
Route::patch('/screens/{screen}/position',
[AdminScreenController::class, 'updatePosition'])
->name('screens.position');
});"""

CODE_LISTING = """public function updatePosition(Request $request, Screen $screen)
{
    $validated = $request->validate([
        'map_x' => 'required|numeric|min:0|max:1200',
        'map_y' => 'required|numeric|min:0|max:900',
        'floor' => 'required|integer|between:0,7',
    ]);
    $screen->update([
        'map_x' => $validated['map_x'],
        'map_y' => $validated['map_y'],
        'floor' => $validated['floor'],
    ]);
    return response()->json(['ok' => true]);
}"""


def build_appendix_user_manual(anchor: Paragraph) -> Paragraph:
    a = add_normal(anchor, "Приложение Б")
    a = add_normal(a, "Руководство пользователя информационной системы")
    a = add_normal(
        a,
        "Настоящее приложение описывает порядок работы пользователей ИС АПРТ в разрезе ролей: "
        "арендатора, оператора и администратора.",
    )

    a = add_normal(a, "Б.1 Вход в систему")
    a = add_normal(
        a,
        "Для начала работы откройте адрес приложения в браузере. Арендатор переходит на /login, "
        "сотрудник ТРЦ — на /admin (администратор) или /login (оператор). Укажите e-mail и пароль, "
        "нажмите «Войти». При неверных данных отображается сообщение об ошибке.",
    )

    a = add_normal(a, "Б.2 Работа арендатора")
    a = add_normal(
        a,
        "После входа открывается раздел /organization. На странице «Обзор» видны последние заявки. "
        "Для новой заявки на рекламу выберите «Заявки на рекламный трафик» → «Создать», укажите экран, "
        "ролик, период и число показов в сутки. Для мероприятия — «Заявки на мероприятия». "
        "Статус заявки и причину отклонения можно посмотреть в карточке заявки. Раздел «Платежи» "
        "содержит счета по подтверждённым заявкам.",
    )
    a = add_image(a, IMG["org"], 14)
    a = add_centered(a, "Рисунок Б.1 – Личный кабинет арендатора")

    a = add_normal(a, "Б.3 Работа оператора")
    a = add_normal(
        a,
        "Оператор входит под учётной записью с ролью operator и работает в контуре /dashboard. "
        "Раздел «Видеоролики» — каталог и импорт из storage/app/approved_videos. "
        "«Плейлисты» — порядок роликов на экране; «Расписание» — дни недели и интервалы времени; "
        "«Журнал показов» — фиксация фактических показов. «Интерактивная карта» — размещение экранов "
        "на поэтажном плане.",
    )
    a = add_image(a, IMG["operator"], 14)
    a = add_centered(a, "Рисунок Б.2 – Рабочее место оператора")

    a = add_normal(a, "Б.4 Работа администратора")
    a = add_normal(
        a,
        "Администратор входит через /admin. В разделе «Медиафайлы» выполняется модерация: "
        "одобрение или отклонение с указанием причины. «План рекламного трафика» и «Коммерческие зоны» — "
        "согласование заявок арендаторов. «Отчёты» и «Аналитика» — выгрузки для руководства. "
        "«История изменений» — журнал activity log.",
    )
    a = add_image(a, IMG["admin"], 14)
    a = add_centered(a, "Рисунок Б.3 – Панель администратора")

    a = add_normal(a, "Б.5 Интерактивная карта")
    a = add_normal(
        a,
        "На странице /map выберите этаж, при необходимости включите режим редактирования, "
        "перетащите маркер экрана и сохраните координаты. Легенда показывает зоны и статус экрана.",
    )
    a = add_image(a, IMG["map"], 14)
    a = add_centered(a, "Рисунок Б.4 – Интерактивная карта ТРЦ «Европейский»")
    return a


def build_appendix_programmer(anchor: Paragraph) -> Paragraph:
    a = add_normal(anchor, "Приложение В")
    a = add_normal(a, "Руководство программиста")
    a = add_normal(
        a,
        "Приложение предназначено для разработчиков и сопровождающих ИС АПРТ. "
        "Приведены структура проекта, фрагменты маршрутов и кода, команды развёртывания.",
    )

    a = add_normal(a, "В.1 Структура проекта Laravel")
    a = add_list(a, "app/Http/Controllers — контроллеры по аудиториям (Admin, Organization, Api);")
    a = add_list(a, "app/Models — Eloquent-модели предметной области;")
    a = add_list(a, "app/Services — PlaylistSyncService, ScreenAirtimeCalculator, VideoImportService;")
    a = add_list(a, "database/migrations — версионирование схемы БД;")
    a = add_list(a, "resources/views — Blade-шаблоны; routes/web.php и routes/api.php — маршруты.")

    a = add_normal(a, "В.2 Развёртывание и запуск")
    a = add_list(a, "composer install && npm install;")
    a = add_list(a, "cp .env.example .env && php artisan key:generate;")
    a = add_list(a, "php artisan migrate:fresh --seed;")
    a = add_list(a, "composer run dev — сервер, очередь, логи и Vite;")
    a = add_list(a, "composer run test — PHPUnit.")

    a = add_normal(
        a,
        "В.3 Фрагмент маршрутов routes/web.php (группы organization и internal.staff):",
    )
    for line in ROUTES_LISTING.splitlines():
        a = add_normal(a, line)

    a = add_centered(a, "Листинг В.1 – Группы маршрутов с ролевым разграничением")

    a = add_normal(
        a,
        "В.4 Метод сохранения координат экрана (Admin\\ScreenController::updatePosition):",
    )
    for line in CODE_LISTING.splitlines():
        a = add_normal(a, line)

    a = add_centered(a, "Листинг В.2 – Метод updatePosition")
    return a


def main() -> None:
    for p in IMG.values():
        if not p.exists():
            raise FileNotFoundError(p)

    shutil.copy2(DOCX, BACKUP)
    doc = Document(DOCX)

    idx_21 = find_para(doc, "2.1 Проектирование архитектуры проекта")
    idx_24 = find_para(doc, "2.4 Разработка серверной части")
    if idx_21 is None or idx_24 is None:
        raise SystemExit("Не найдены границы раздела 2.1–2.4")

    delete_between(doc, idx_21, idx_24)

    h21 = doc.paragraphs[idx_21]
    tail = build_section_21(h21)
    h22 = add_heading3(tail, "2.2 Разработка интерфейсов")
    tail = build_section_22(h22)
    h23 = add_heading3(tail, "2.3 Разработка клиентской части")
    build_section_23(h23)

    # Appendices: replace content from Приложение Б through end of old В (before abbrev)
    idx_app_b = find_para(doc, "Приложение Б")
    idx_app_g = find_para(doc, "Приложение Г")
    if idx_app_b is None or idx_app_g is None:
        raise SystemExit("Не найдены приложения Б/Г")

    delete_between(doc, idx_app_b - 1, idx_app_g)

    anchor = doc.paragraphs[idx_app_b - 1]
    build_appendix_user_manual(anchor)
    idx_new_v = find_para(doc, "Приложение Г")
    if idx_new_v is None:
        raise SystemExit("Приложение Г не найдено")
    build_appendix_programmer(doc.paragraphs[idx_new_v - 1])

    doc.save(DOCX)
    print("OK:", DOCX.name)
    print("Backup:", BACKUP.name)


if __name__ == "__main__":
    main()
