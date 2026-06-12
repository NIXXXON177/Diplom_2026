"""Анализ и исправление подписей таблиц в пояснительной записке."""

from __future__ import annotations

import shutil
import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

from docx_helpers import FONT_NAME

W = "{http://schemas.openxmlformats.org/wordprocessingml/2006/main}"
ROOT = Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom")
DOCX = max(
    (p for p in ROOT.glob("*.docx") if "pre_" not in p.name and "backup" not in p.name),
    key=lambda p: p.stat().st_mtime,
)
BACKUP = ROOT / "Объяснительная_записка_pre_tables.docx"


def paragraph_text(p_el) -> str:
    return "".join(t.text or "" for t in p_el.iter(W + "t")).strip()


def is_table_caption(text: str) -> bool:
    t = text.strip()
    return t.startswith("Таблица") and "–" in t


def format_caption_element(p_el) -> None:
    pPr = p_el.find(qn("w:pPr"))
    if pPr is None:
        pPr = OxmlElement("w:pPr")
        p_el.insert(0, pPr)

    pStyle = pPr.find(qn("w:pStyle"))
    if pStyle is None:
        pStyle = OxmlElement("w:pStyle")
        pPr.append(pStyle)
    pStyle.set(qn("w:val"), "Normal")

    jc = pPr.find(qn("w:jc"))
    if jc is None:
        jc = OxmlElement("w:jc")
        pPr.append(jc)
    jc.set(qn("w:val"), "left")

    ind = pPr.find(qn("w:ind"))
    if ind is None:
        ind = OxmlElement("w:ind")
        pPr.append(ind)
    ind.set(qn("w:firstLine"), "0")
    ind.set(qn("w:firstLineChars"), "0")

    for r in p_el.findall(qn("w:r")):
        rPr = r.find(qn("w:rPr"))
        if rPr is None:
            rPr = OxmlElement("w:rPr")
            r.insert(0, rPr)
        rFonts = rPr.find(qn("w:rFonts"))
        if rFonts is None:
            rFonts = OxmlElement("w:rFonts")
            rPr.insert(0, rFonts)
        for attr in ("ascii", "hAnsi", "cs", "eastAsia"):
            rFonts.set(qn(f"w:{attr}"), FONT_NAME)


def find_preceding_table_index(children: list, caption_index: int) -> int | None:
    """Ищет ближайшую таблицу перед подписью (через пустые абзацы)."""
    for j in range(caption_index - 1, -1, -1):
        tag = children[j].tag
        if tag == qn("w:tbl"):
            return j
        if tag == qn("w:p"):
            if paragraph_text(children[j]):
                return None
            continue
        return None
    return None


def analyze() -> None:
    with zipfile.ZipFile(DOCX) as z:
        root = ET.fromstring(z.read("word/document.xml"))
    body = root.find(W + "body")
    children = list(body)
    for i, el in enumerate(children):
        if el.tag != qn("w:p"):
            continue
        text = paragraph_text(el)
        if not is_table_caption(text):
            continue
        prev_tag = children[i - 1].tag.split("}")[-1] if i > 0 else None
        next_tag = children[i + 1].tag.split("}")[-1] if i + 1 < len(children) else None
        tbl_before = find_preceding_table_index(children, i)
        pos = "above" if next_tag == "tbl" else ("below" if tbl_before is not None else "orphan")
        pPr = el.find(W + "pPr")
        ind = pPr.find(W + "ind") if pPr is not None else None
        fl = ind.get(W + "firstLine") if ind is not None else None
        print(f"P{i}: {pos} prev={prev_tag} next={next_tag} firstLine={fl}")
        print(f"  {text[:80]}")


def fix_docx() -> None:
    shutil.copy2(DOCX, BACKUP)
    doc = Document(DOCX)
    body = doc.element.body
    moved = 0
    formatted = 0

    # 1. Форматирование всех подписей
    for el in body:
        if el.tag != qn("w:p"):
            continue
        if is_table_caption(paragraph_text(el)):
            format_caption_element(el)
            formatted += 1

    # 2. Перенос подписей над таблицами
    while True:
        children = list(body)
        changed = False
        for i, el in enumerate(children):
            if el.tag != qn("w:p") or not is_table_caption(paragraph_text(el)):
                continue
            if i + 1 < len(children) and children[i + 1].tag == qn("w:tbl"):
                continue
            tbl_idx = find_preceding_table_index(children, i)
            if tbl_idx is None:
                continue
            tbl_el = children[tbl_idx]
            body.remove(el)
            tbl_pos = list(body).index(tbl_el)
            body.insert(tbl_pos, el)
            moved += 1
            changed = True
            break
        if not changed:
            break

    doc.save(DOCX)
    print(f"OK: {DOCX.name}")
    print(f"Backup: {BACKUP.name}")
    print(f"Formatted captions: {formatted}, moved above table: {moved}")


if __name__ == "__main__":
    import sys

    if len(sys.argv) > 1 and sys.argv[1] == "analyze":
        analyze()
    else:
        fix_docx()
