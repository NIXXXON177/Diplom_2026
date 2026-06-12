"""Courier New 14 pt для inline-кода (`...`) в пояснительной записке."""

from __future__ import annotations

import shutil
from pathlib import Path

from docx import Document

from docx_helpers import CODE_FONT_NAME, CODE_FONT_SIZE, fix_document_code_font

ROOT = Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom")
DOCX = ROOT / "Объяснительная_записка.docx"
if not DOCX.exists():
    DOCX = max(
        (
            p
            for p in ROOT.glob("*.docx")
            if "pre_" not in p.name
            and "backup" not in p.name
            and "code_font" not in p.name
            and not p.name.endswith(".tmp.docx")
        ),
        key=lambda p: p.stat().st_mtime,
    )
BACKUP = ROOT / "Объяснительная_записка_pre_code_font.docx"


def main() -> None:
    if not BACKUP.exists():
        shutil.copy2(DOCX, BACKUP)
    doc = Document(DOCX)
    changed = fix_document_code_font(doc)
    tmp = DOCX.with_suffix(".tmp.docx")
    doc.save(tmp)
    try:
        tmp.replace(DOCX)
        out = DOCX
    except PermissionError:
        fallback = DOCX.with_name(DOCX.stem + "_code_font.docx")
        tmp.replace(fallback)
        out = fallback
        print(f"WARNING: close {DOCX.name} in Word and rename {fallback.name} -> {DOCX.name}")
    print(f"Updated: {out.name}")
    print(f"Paragraphs/cells fixed: {changed}")
    print(f"Code font: {CODE_FONT_NAME} {CODE_FONT_SIZE.pt} pt")


if __name__ == "__main__":
    main()
