"""Удаление «склеенной» таблицы и восстановление таблиц 7–9 в § 2.1."""

from __future__ import annotations

import shutil
from pathlib import Path

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.text.paragraph import Paragraph

from docx_helpers import format_table_caption, set_run_font

ROOT = Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom")
DOCX = max(
    (p for p in ROOT.glob("*.docx") if "pre_" not in p.name and "backup" not in p.name),
    key=lambda p: p.stat().st_mtime,
)
BACKUP = ROOT / "Объяснительная_записка_pre_broken_tables.docx"

TABLE_7 = (
    "Таблица 7 – Роли и контуры системы",
    ["Роль", "Middleware", "URL-префикс", "Основные разделы"],
    [
        ["Администратор", "admin", "/admin", "Медиа, заявки, экраны, отчёты"],
        ["Оператор", "internal.staff", "/dashboard, /map", "Плейлисты, расписание, журнал"],
        ["Арендатор", "organization", "/organization", "Заявки, платежи"],
    ],
)

TABLE_8 = (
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

TABLE_9 = (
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

CLIENT_TABLE = (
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


def find_para(doc: Document, prefix: str) -> Paragraph | None:
    for p in doc.paragraphs:
        if p.text.strip().startswith(prefix):
            return p
    return None


def insert_paragraph_after(paragraph: Paragraph, text: str = "", style: str | None = "Normal") -> Paragraph:
    new_p = OxmlElement("w:p")
    paragraph._p.addnext(new_p)
    new_para = Paragraph(new_p, paragraph._parent)
    if style:
        new_para.style = style
    if text:
        run = new_para.add_run(text)
        set_run_font(run)
    return new_para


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


def remove_following_tables(body, after_el, until_text_prefix: str) -> int:
    removed = 0
    while True:
        nxt = after_el.getnext()
        if nxt is None:
            break
        if nxt.tag == qn("w:tbl"):
            body.remove(nxt)
            removed += 1
            continue
        if nxt.tag == qn("w:p"):
            text = "".join(t.text or "" for t in nxt.iter(qn("w:t"))).strip()
            if text.startswith(until_text_prefix):
                break
        break
    return removed


def replace_table_after_caption(doc: Document, caption: str, headers: list[str], rows: list[list[str]]) -> bool:
    for p in doc.paragraphs:
        if p.text.strip() != caption:
            continue
        nxt = p._p.getnext()
        if nxt is None or nxt.tag != qn("w:tbl"):
            return False
        doc.element.body.remove(nxt)
        add_table_after(p, headers, rows)
        return True
    return False


def caption_exists(doc: Document, caption: str) -> bool:
    return any(p.text.strip() == caption for p in doc.paragraphs)


def main() -> None:
    shutil.copy2(DOCX, BACKUP)
    doc = Document(DOCX)
    body = doc.element.body

    # 1. Удалить «склеенные» таблицы после абзаца о сборке фронтенда
    build_para = find_para(doc, "Сборка фронтенда:")
    removed = 0
    if build_para is not None:
        removed = remove_following_tables(body, build_para._p, "2.4")

    # 2. Восстановить таблицы 7–9 в § 2.1, если их нет
    roles_para = find_para(doc, "Роли задаются таблицей roles")
    if roles_para is not None and not caption_exists(doc, TABLE_7[0]):
        anchor = add_table_with_caption(roles_para, *TABLE_7)
        anchor = insert_paragraph_after(
            anchor,
            "Соответствие ключевых функций маршрутам web-приложения приведено в таблице 8.",
        )
        anchor = add_table_with_caption(anchor, *TABLE_8)

    api_para = find_para(doc, "REST API оформлен с префиксом /api/v1")
    if api_para is not None and not caption_exists(doc, TABLE_9[0]):
        intro_el = OxmlElement("w:p")
        api_para._p.addprevious(intro_el)
        intro = Paragraph(intro_el, api_para._parent)
        run = intro.add_run("Основные сценарии использования системы обобщены в таблице 9.")
        set_run_font(run)
        add_table_with_caption(intro, *TABLE_9)

    # 3. Обновить таблицу клиентских ресурсов в § 2.3
    replace_table_after_caption(doc, CLIENT_TABLE[0], CLIENT_TABLE[1], CLIENT_TABLE[2])

    doc.save(DOCX)
    print(f"OK: {DOCX.name}")
    print(f"Backup: {BACKUP.name}")
    print(f"Removed orphan tables after § 2.3: {removed}")


if __name__ == "__main__":
    main()
