"""Общие функции для правки пояснительной записки (docx)."""

from __future__ import annotations

import re
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Pt
from docx.text.paragraph import Paragraph
from docx.text.run import Run

FONT_NAME = "Times New Roman"
CODE_FONT_NAME = "Courier New"
BODY_FONT_SIZE = Pt(14)
CODE_FONT_SIZE = Pt(14)

_CODE_RE = re.compile(r"`([^`]*)`")


def set_run_font(run: Run, name: str = FONT_NAME) -> None:
    run.font.name = name
    r = run._element
    rPr = r.get_or_add_rPr()
    rFonts = rPr.find(qn("w:rFonts"))
    if rFonts is None:
        rFonts = OxmlElement("w:rFonts")
        rPr.insert(0, rFonts)
    for attr in ("ascii", "hAnsi", "cs", "eastAsia"):
        rFonts.set(qn(f"w:{attr}"), name)


def set_code_run_font(run: Run) -> None:
    set_run_font(run, CODE_FONT_NAME)
    run.font.size = CODE_FONT_SIZE


def set_body_run_font(run: Run) -> None:
    set_run_font(run, FONT_NAME)
    run.font.size = BODY_FONT_SIZE


def add_run_with_font(paragraph: Paragraph, text: str, name: str = FONT_NAME) -> Run:
    run = paragraph.add_run(text)
    if name == CODE_FONT_NAME:
        set_code_run_font(run)
    else:
        set_body_run_font(run)
    return run


def ensure_paragraph_font(paragraph: Paragraph, name: str = FONT_NAME) -> None:
    for run in paragraph.runs:
        if name == CODE_FONT_NAME:
            set_code_run_font(run)
        else:
            set_body_run_font(run)


def _clear_runs(paragraph: Paragraph) -> None:
    p_elem = paragraph._p
    for run in list(paragraph.runs):
        p_elem.remove(run._element)


def populate_paragraph_text(paragraph: Paragraph, text: str, *, body_size: bool = True) -> None:
    """Вставить текст; фрагменты в `обратных кавычках` — Courier New 14 pt."""
    _clear_runs(paragraph)
    pos = 0
    for match in _CODE_RE.finditer(text):
        if match.start() > pos:
            run = paragraph.add_run(text[pos : match.start()])
            set_body_run_font(run) if body_size else set_run_font(run)
        code_run = paragraph.add_run(match.group(1))
        set_code_run_font(code_run)
        pos = match.end()
    if pos < len(text):
        run = paragraph.add_run(text[pos:])
        set_body_run_font(run) if body_size else set_run_font(run)


def fix_paragraph_code_font(paragraph: Paragraph, *, skip_headings: bool = True) -> bool:
    """Переразметить run'ы: код в `кавычках` → Courier New 14 pt."""
    if skip_headings:
        style_name = paragraph.style.name if paragraph.style else ""
        if style_name in ("Heading 1", "Heading 2", "Title"):
            return False

    full = "".join(run.text for run in paragraph.runs)
    if "`" not in full:
        return False

    alignment = paragraph.alignment
    populate_paragraph_text(paragraph, full)
    paragraph.alignment = alignment
    return True


def fix_document_code_font(document) -> int:
    """Исправить inline-код во всём документе. Возвращает число изменённых абзацев."""
    changed = 0
    for paragraph in document.paragraphs:
        if fix_paragraph_code_font(paragraph):
            changed += 1
    for table in document.tables:
        for row in table.rows:
            for cell in row.cells:
                for paragraph in cell.paragraphs:
                    if fix_paragraph_code_font(paragraph):
                        changed += 1
    return changed


def clear_first_line_indent(paragraph: Paragraph) -> None:
    pf = paragraph.paragraph_format
    pf.first_line_indent = Pt(0)
    pPr = paragraph._p.get_or_add_pPr()
    ind = pPr.find(qn("w:ind"))
    if ind is None:
        ind = OxmlElement("w:ind")
        pPr.append(ind)
    ind.set(qn("w:firstLine"), "0")
    ind.set(qn("w:firstLineChars"), "0")


def format_table_caption(paragraph: Paragraph) -> None:
    paragraph.style = "Normal"
    paragraph.alignment = WD_ALIGN_PARAGRAPH.LEFT
    clear_first_line_indent(paragraph)
    ensure_paragraph_font(paragraph)
