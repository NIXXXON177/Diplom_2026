from docx import Document
from pathlib import Path

W = "{http://schemas.openxmlformats.org/wordprocessingml/2006/main}"
doc = max(
    (
        p
        for p in Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom").glob("*.docx")
        if "pre_" not in p.name and "backup" not in p.name and "pre_client" not in p.name
    ),
    key=lambda p: p.stat().st_mtime,
)
d = Document(doc)
lines = ["FILE: " + doc.name]
for i in range(234, 395):
    p = d.paragraphs[i]
    t = p.text.strip()
    img = bool(p._element.findall(".//" + W + "drawing"))
    if t or img:
        prefix = "IMG " if img else ""
        lines.append(f"{i:3d}|{p.style.name}| {prefix}{t}")

Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom\storage\app\ch2_dump.txt").write_text(
    "\n".join(lines), encoding="utf-8"
)
