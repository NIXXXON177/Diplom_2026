"""Обновление раздела 2.3 и удаление приложения Б в пояснительной записке."""

from __future__ import annotations

import shutil
from copy import deepcopy
from pathlib import Path

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.shared import Cm, Pt
from docx.text.paragraph import Paragraph

from docx_helpers import format_table_caption, populate_paragraph_text, set_body_run_font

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
BACKUP = ROOT / "Объяснительная_записка_pre_client.docx"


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
    element = paragraph._element
    element.getparent().remove(element)


def add_normal(after: Paragraph, text: str) -> Paragraph:
    return insert_paragraph_after(after, text, "Normal")


def add_list_item(after: Paragraph, text: str) -> Paragraph:
    return insert_paragraph_after(after, text, "List Paragraph")


def add_heading4(after: Paragraph, text: str) -> Paragraph:
    return insert_paragraph_after(after, text, "Heading 4")


def add_centered_caption(after: Paragraph, text: str) -> Paragraph:
    p = insert_paragraph_after(after, text, "Normal")
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    return p


def add_centered_image(after: Paragraph, image_path: Path, width_cm: float = 14.5) -> Paragraph:
    p = insert_paragraph_after(after, "", "Normal")
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run()
    run.add_picture(str(image_path), width=Cm(width_cm))
    return p


def add_table_caption(after: Paragraph, caption: str) -> Paragraph:
    p = insert_paragraph_after(after, caption, "Normal")
    format_table_caption(p)
    return p


def add_table_after(paragraph: Paragraph, headers: list[str], rows: list[list[str]]) -> Paragraph:
    doc = paragraph.part.document
    table = doc.add_table(rows=1, cols=len(headers))
    table.style = "Table Grid"
    hdr_cells = table.rows[0].cells
    for i, header in enumerate(headers):
        hdr_cells[i].text = header
    for row in rows:
        cells = table.add_row().cells
        for i, value in enumerate(row):
            cells[i].text = value

    tbl, p = table._tbl, paragraph._p
    p.addnext(tbl)
    # paragraph after table
    after_tbl = Paragraph(OxmlElement("w:p"), paragraph._parent)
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


def replace_appendix_letters(text: str) -> str:
    replacements = [
        ("Приложение Д", "Приложение Г"),
        ("Приложение Г", "Приложение В"),
        ("Приложение В", "Приложение Б"),
        ("Листинг Г.1", "Листинг В.1"),
        ("Листинг В.1", "Листинг Б.1"),
        ("листинге Г.1", "листинге В.1"),
        ("листинге В.1", "листинге Б.1"),
        ("Рисунок Б.", "REMOVED_"),
        ("Рисунок А.", "Рисунок А."),
    ]
    result = text
    for old, new in replacements:
        result = result.replace(old, new)
    return result.replace("REMOVED_", "Рисунок Б.")


def build_section_23(heading_para: Paragraph) -> Paragraph:
    anchor = heading_para
    images = {
        "org": SCREENSHOTS / "fig13-organization.png",
        "admin": SCREENSHOTS / "fig14-admin.png",
        "operator": SCREENSHOTS / "fig15-operator.png",
        "map": SCREENSHOTS / "fig16-map.png",
    }
    for key, path in images.items():
        if not path.exists():
            raise FileNotFoundError(path)

    anchor = add_normal(
        anchor,
        "Клиентская часть информационной системы АПРТ реализована как многоконтурное веб-приложение "
        "с серверным рендерингом (Blade) и точечной клиентской интерактивностью. В отличие от SPA-решений, "
        "основной HTML формируется на сервере Laravel, а стили и скрипты подключаются через Vite. "
        "Такой подход снижает сложность развёртывания, обеспечивает CSRF-защиту форм «из коробки» "
        "и позволяет разделить интерфейсы арендатора, оператора и администратора без дублирования бизнес-логики.",
    )

    anchor = add_normal(anchor, "Клиентская часть решает следующие задачи:")
    tasks = [
        "представление данных предметной области в таблицах, карточках и формах ввода;",
        "навигация по ролевым контурам с фиксированным боковым меню;",
        "создание и просмотр заявок на рекламный эфир и коммерческие зоны;",
        "работа оператора с плейлистами, расписанием и журналом показов;",
        "визуализация экранов на интерактивной карте ТРЦ;",
        "отображение статусов модерации, согласования и платежей;",
        "точечная интерактивность (фильтры, модальные окна, drag-and-drop на карте) без полного SPA.",
    ]
    for task in tasks:
        anchor = add_list_item(anchor, task)

    anchor = add_heading4(anchor, "Структура клиентских ресурсов")
    anchor = add_normal(
        anchor,
        "Представление (view-слой) сосредоточено в каталоге resources/views/. "
        "Шаблоны сгруппированы по аудиториям и переиспользуемым компонентам. "
        "Основная структура каталогов приведена в таблице ниже.",
    )
    anchor = add_table_with_caption(
        anchor,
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

    anchor = add_heading4(anchor, "Технологический стек и сборка")
    anchor = add_normal(
        anchor,
        "Для оформления интерфейса используется Tailwind CSS v4 с кастомной темой (@theme в app.css): "
        "шрифт Inter, фирменные оттенения синего (#2c5f8a), нейтральные поверхности и семантические цвета статусов. "
        "Сборка выполняется Vite (laravel-vite-plugin); в production генерируются минифицированные CSS/JS-бандлы. "
        "Alpine.js подключается через CDN в layout-шаблонах и применяется для локальной интерактивности "
        "(раскрывающиеся блоки, фильтры, подтверждения действий). Минимальная ширина макета задана 1280 px "
        "(html { min-width: 1280px; }) — интерфейс ориентирован на настольные рабочие места сотрудников ТРЦ и арендаторов.",
    )

    anchor = add_heading4(anchor, "Ролевые контуры интерфейса")
    anchor = add_normal(
        anchor,
        "Пользовательский интерфейс разделён на три контура (см. п. 2.2). Каждый контур имеет собственный layout, "
        "набор пунктов бокового меню и набор Blade-шаблонов. Переход на «чужой» URL блокируется middleware "
        "с кодом HTTP 403. Ниже приведено описание ключевых экранов с иллюстрациями.",
    )

    # Organization
    anchor = add_normal(
        anchor,
        "Личный кабинет арендатора (/organization) предназначен для внешних контрагентов ТРЦ. "
        "На странице «Обзор» отображаются приветственный блок, быстрые действия («Новая заявка на рекламу», "
        "«Новая заявка на мероприятие») и таблицы последних заявок на экраны и коммерческие зоны со статусами. "
        "Боковое меню содержит разделы: поиск, заявки на рекламный трафик, заявки на мероприятия, платежи. "
        "Формы создания заявок реализованы отдельными шаблонами с серверной валидацией и отображением причин отклонения.",
    )
    anchor = add_centered_image(anchor, images["org"])
    anchor = add_centered_caption(anchor, "Рисунок 13 – Личный кабинет арендатора (раздел «Обзор»)")

    # Admin
    anchor = add_normal(
        anchor,
        "Панель администратора (/admin) объединяет функции модерации, согласования заявок, управления справочниками "
        "и отчётности. Рабочий стол содержит карточки быстрого доступа к плейлистам, матрице эфира, плану рекламного "
        "трафика и карте экранов; таблицу «План по дням» с расчётом секунд эфира и дохода; блоки «Монтаж: ждут обновления» "
        "и «Ожидают решения» для оперативного контроля. Расширенное меню включает мероприятия, медиафайлы, арендаторов, "
        "аналитику, отчёты, платежи и журнал изменений (activity log).",
    )
    anchor = add_centered_image(anchor, images["admin"])
    anchor = add_centered_caption(anchor, "Рисунок 14 – Панель администратора (рабочий стол)")

    # Operator
    anchor = add_normal(
        anchor,
        "Рабочее место оператора (/dashboard и связанные разделы /screens, /playlists, /schedules, /logs) "
        "ориентировано на подготовку эфира после согласования заявок. На странице «Обзор» выводятся агрегированные "
        "показатели: число экранов, коммерческих зон, видеороликов и показов за текущий день; блок «Ближайшие показы»; "
        "список последних импортов из служебной папки. Оператор не изменяет статусы модерации и согласования — "
        "эти действия доступны только администратору (см. п. 1.2).",
    )
    anchor = add_centered_image(anchor, images["operator"])
    anchor = add_centered_caption(anchor, "Рисунок 15 – Рабочее место оператора (раздел «Обзор»)")

    # Map
    anchor = add_heading4(anchor, "Интерактивная карта ТРЦ")
    anchor = add_normal(
        anchor,
        "Отдельный клиентский модуль — интерактивная карта (/map, также доступна из контура администратора). "
        "Компонент resources/views/map/partials/mall-map.blade.php подключает SVG-планы этажей 0–7, "
        "переключатель этажей с количеством экранов, легенду зон и маркеры экранов. "
        "Клиентская логика public/js/map.js (функция mallMapPage) использует библиотеку Panzoom для масштабирования "
        "и перемещения схемы. В режиме редактирования оператор или администратор перетаскивает маркер экрана; "
        "координаты map_x/map_y и этаж сохраняются AJAX-запросом PATCH на маршрут screens.position. "
        "Данные экранов и зон передаются при инициализации через MapController::mapViewData().",
    )
    anchor = add_centered_image(anchor, images["map"])
    anchor = add_centered_caption(anchor, "Рисунок 16 – Интерактивная карта ТРЦ «Европейский» (1 этаж)")

    anchor = add_heading4(anchor, "Единообразие и удобство использования")
    anchor = add_normal(
        anchor,
        "Во всех контурах применены единые принципы проектирования UI: боковая панель навигации, "
        "верхний заголовок страницы, табличное представление реестров, цветовая индикация статусов "
        "(«Одобрено», «На модерации», «Отклонено»), карточки быстрых действий на dashboard-страницах. "
        "Формы используют CSRF-токены Laravel; сообщения об ошибках валидации выводятся рядом с полями. "
        "Таким образом, клиентская часть обеспечивает полный цикл работы пользователя — от подачи заявки "
        "арендатором до планирования эфира оператором и контроля администратором — в едином визуальном стиле.",
    )

    return anchor


def main() -> None:
    if not DOCX.exists():
        raise SystemExit(f"Не найден файл: {DOCX}")

    shutil.copy2(DOCX, BACKUP)
    doc = Document(DOCX)
    paras = doc.paragraphs

    # --- 1. Удалить приложение Б (экранные формы) ---
    start_b = end_b = None
    for i, p in enumerate(paras):
        t = p.text.strip()
        if t == "Приложение Б":
            start_b = i
        if start_b is not None and t == "Приложение В" and i > start_b:
            end_b = i
            break

    if start_b is None or end_b is None:
        raise SystemExit(f"Не найдены границы приложения Б: start={start_b}, end={end_b}")

    for i in range(end_b - 1, start_b - 1, -1):
        delete_paragraph(doc.paragraphs[i])

    # --- 2. Переименовать приложения В→Б, Г→В, Д→Г ---
    for p in doc.paragraphs:
        if not p.text.strip():
            continue
        new_text = p.text
        if "Приложение" in new_text or "Листинг" in new_text or "листинге" in new_text:
            # порядок замен важен: от конца алфавита
            if new_text.strip() == "Приложение Д":
                p.text = "Приложение Г"
            elif new_text.strip() == "Приложение Г":
                p.text = "Приложение В"
            elif new_text.strip() == "Приложение В":
                p.text = "Приложение Б"
            elif "Листинг Г.1" in new_text:
                p.text = new_text.replace("Листинг Г.1", "Листинг В.1")
            elif "листинге Г.1" in new_text:
                p.text = new_text.replace("листинге Г.1", "листинге В.1")
            elif "Листинг В.1" in new_text:
                p.text = new_text.replace("Листинг В.1", "Листинг Б.1")
            elif "листинге В.1" in new_text:
                p.text = new_text.replace("листинге В.1", "листинге Б.1")

    # --- 3. Заменить раздел 2.3 ---
    paras = doc.paragraphs
    idx_23 = idx_24 = None
    for i, p in enumerate(paras):
        if p.text.strip() == "2.3 Разработка клиентской части":
            idx_23 = i
        if idx_23 is not None and p.text.strip() == "2.4 Разработка серверной части":
            idx_24 = i
            break

    if idx_23 is None or idx_24 is None:
        raise SystemExit(f"Не найден раздел 2.3: {idx_23}, {idx_24}")

    heading = doc.paragraphs[idx_23]
    for i in range(idx_24 - 1, idx_23, -1):
        delete_paragraph(doc.paragraphs[i])

    build_section_23(heading)

    doc.save(DOCX)
    print(f"OK: обновлён {DOCX.name}")
    print(f"Резервная копия: {BACKUP.name}")


if __name__ == "__main__":
    main()
