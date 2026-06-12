import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path
from collections import Counter

doc = max(
    (
        p
        for p in Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom").glob("*.docx")
        if "pre_" not in p.name and "backup" not in p.name
    ),
    key=lambda p: p.stat().st_mtime,
)
W = "{http://schemas.openxmlformats.org/wordprocessingml/2006/main}"


def twips_to_cm(twips):
    if twips is None:
        return None
    return round(int(twips) / 567.0, 2)


def twips_to_pt(twips):
    if twips is None:
        return None
    return round(int(twips) / 20.0, 1)


def halfpt_to_pt(val):
    if val is None:
        return None
    return round(int(val) / 2.0, 1)


def get_attr(el, name):
    if el is None:
        return None
    return el.get(W + name) or el.get(name)


def fmt_spacing(sp):
    if not sp:
        return "default"
    b = get_attr(sp, "before")
    a = get_attr(sp, "after")
    line = get_attr(sp, "line")
    rule = get_attr(sp, "lineRule")
    parts = []
    if b:
        parts.append(f"before={twips_to_pt(b)}pt")
    if a:
        parts.append(f"after={twips_to_pt(a)}pt")
    if line:
        if rule == "auto":
            parts.append(f"line=multiple {round(int(line)/240, 2)}")
        elif rule == "exact":
            parts.append(f"line=exact {twips_to_pt(line)}pt")
        else:
            parts.append(f"line={line}/{rule}")
    return ", ".join(parts) or "none"


def fmt_ind(ind):
    if not ind:
        return "none"
    parts = []
    for k, label in [("left", "left"), ("firstLine", "firstLine"), ("hanging", "hanging"), ("right", "right")]:
        v = get_attr(ind, k)
        if v:
            parts.append(f"{label}={twips_to_cm(v)}cm")
    return ", ".join(parts) or "none"


with zipfile.ZipFile(doc) as z:
    doc_xml = z.read("word/document.xml")
    styles_xml = z.read("word/styles.xml")

root = ET.fromstring(doc_xml)
styles_root = ET.fromstring(styles_xml)

style_info = {}
for st in styles_root.findall(W + "style"):
    sid = get_attr(st, "styleId")
    name_el = st.find(W + "name")
    name = get_attr(name_el, "val") if name_el is not None else sid
    based_on = st.find(W + "basedOn")
    pPr = st.find(W + "pPr")
    rPr = st.find(W + "rPr")
    info = {
        "name": name,
        "type": get_attr(st, "type"),
        "basedOn": get_attr(based_on, "val") if based_on is not None else None,
    }
    if pPr is not None:
        info["pPr"] = {
            "jc": get_attr(pPr.find(W + "jc"), "val") if pPr.find(W + "jc") is not None else None,
            "ind": pPr.find(W + "ind"),
            "spacing": pPr.find(W + "spacing"),
            "outlineLvl": get_attr(pPr.find(W + "outlineLvl"), "val")
            if pPr.find(W + "outlineLvl") is not None
            else None,
        }
    if rPr is not None:
        rfonts = rPr.find(W + "rFonts")
        sz = rPr.find(W + "sz")
        b = rPr.find(W + "b")
        info["rPr"] = {
            "font": get_attr(rfonts, "ascii") if rfonts is not None else None,
            "size_pt": halfpt_to_pt(get_attr(sz, "val")) if sz is not None else None,
            "bold": b is not None and get_attr(b, "val") != "0",
        }
    style_info[sid] = info

print("=== PAGE SETUP ===")
for i, sect in enumerate(root.findall(".//" + W + "sectPr")):
    pgSz = sect.find(W + "pgSz")
    pgMar = sect.find(W + "pgMar")
    titlePg = sect.find(W + "titlePg")
    print(f"\nSection {i+1}{' (title page)' if titlePg is not None else ''}:")
    print(
        f"  Size: {twips_to_cm(get_attr(pgSz,'w'))} x {twips_to_cm(get_attr(pgSz,'h'))} cm"
    )
    pgMar = sect.find(W + "pgMar")
    print(
        f"  Margins: top={twips_to_cm(get_attr(pgMar,'top'))}, "
        f"bottom={twips_to_cm(get_attr(pgMar,'bottom'))}, "
        f"left={twips_to_cm(get_attr(pgMar,'left'))}, "
        f"right={twips_to_cm(get_attr(pgMar,'right'))} cm"
    )
    print(
        f"  Header/footer from edge: {twips_to_cm(get_attr(pgMar,'header'))} / "
        f"{twips_to_cm(get_attr(pgMar,'footer'))} cm"
    )

print("\n=== PARAGRAPH STYLES (headings + special) ===")
targets = [
    "Normal",
    "heading 1",
    "heading 2",
    "heading 3",
    "heading 4",
    "Title",
    "Subtitle",
    "toc 1",
    "toc 2",
    "toc 3",
    "Caption",
    "List Paragraph",
    "List Number",
    "No Spacing",
    "Header",
    "Footer",
]
for target in targets:
    for sid, info in style_info.items():
        if info.get("name", "").lower() != target:
            continue
        print(f"\n{target.upper()} [id={sid}]")
        if info.get("basedOn"):
            base_name = style_info.get(info["basedOn"], {}).get("name", info["basedOn"])
            print(f"  based on: {base_name}")
        rpr = info.get("rPr") or {}
        if rpr:
            print(
                f"  font: {rpr.get('font')}, size: {rpr.get('size_pt')} pt, "
                f"bold: {rpr.get('bold')}"
            )
        ppr = info.get("pPr") or {}
        if ppr.get("jc"):
            print(f"  align: {ppr['jc']}")
        if ppr.get("outlineLvl") is not None:
            print(f"  outline level: {ppr['outlineLvl']}")
        print(f"  indent: {fmt_ind(ppr.get('ind'))}")
        print(f"  spacing: {fmt_spacing(ppr.get('spacing'))}")

print("\n=== FONT SIZES IN DOCUMENT (runs) ===")
sizes = Counter()
fonts = Counter()
for r in root.iter(W + "r"):
    rPr = r.find(W + "rPr")
    if rPr is None:
        continue
    sz = rPr.find(W + "sz")
    rf = rPr.find(W + "rFonts")
    if sz is not None:
        sizes[halfpt_to_pt(get_attr(sz, "val"))] += 1
    if rf is not None:
        fonts[get_attr(rf, "ascii") or get_attr(rf, "hAnsi")] += 1
for pt, cnt in sorted(sizes.items(), key=lambda x: -x[1]):
    print(f"  {pt} pt: {cnt} runs")
print("Fonts:", dict(fonts.most_common(5)))

print("\n=== TABLE CELL PARAGRAPH FORMATTING (sample) ===")
tables = root.findall(".//" + W + "tbl")
print(f"Tables count: {len(tables)}")
for ti, tbl in enumerate(tables[:3]):
    rows = tbl.findall(W + "tr")
    print(f"\nTable {ti+1}: {len(rows)} rows")
    for ri, tr in enumerate(rows[:2]):
        for ci, tc in enumerate(tr.findall(W + "tc")[:2]):
            p = tc.find(W + "p")
            if p is None:
                continue
            pPr = p.find(W + "pPr")
            pStyle = pPr.find(W + "pStyle") if pPr is not None else None
            sid = get_attr(pStyle, "val") if pStyle is not None else "Normal"
            sn = style_info.get(sid, {}).get("name", sid)
            texts = "".join(t.text or "" for t in p.iter(W + "t")).strip()[:40]
            sp = pPr.find(W + "spacing") if pPr is not None else None
            ind = pPr.find(W + "ind") if pPr is not None else None
            jc = pPr.find(W + "jc") if pPr is not None else None
            print(f"  r{ri+1}c{ci+1} style={sn}: '{texts}'")
            print(f"    spacing: {fmt_spacing(sp)}")
            print(f"    indent: {fmt_ind(ind)}")
            print(f"    align: {get_attr(jc,'val')}")

print("\n=== GOST 7.32-2017 CHECK (typical diploma requirements) ===")
checks = [
    ("Paper A4 210x297 mm", "21.0 x 29.7 cm (doc uses US Letter 21.59 x 27.94)"),
    ("Font Times New Roman 14 pt", "Times New Roman, mostly 14 pt in body"),
    ("Line spacing 1.5", "1.5 (line=360 auto) in Normal style"),
    ("First line indent 1.25 cm", "1.25 cm in Normal style"),
    ("Text justify", "511/562 paragraphs = both (justify)"),
    ("Left margin >= 30 mm", "Section 2: 2.3 cm (23 mm) - BELOW 30 mm"),
    ("Right margin ~ 10-15 mm", "Section 2: 0.8 cm (8 mm)"),
    ("Top/bottom ~ 20 mm", "Section 2: 1.5 cm (15 mm)"),
]
for req, actual in checks:
    print(f"  {req}: {actual}")

print("\n=== SECTION BREAKS & KEY PARAGRAPHS ===")
paras = root.findall(".//" + W + "body/" + W + "p")
for i, p in enumerate(paras):
    if p.find(".//" + W + "sectPr") is not None:
        text = "".join(t.text or "" for t in p.iter(W + "t")).strip()[:70]
        print(f"  Section break after para {i}: '{text}'")

print("\n=== LIST STYLES ===")
for st in styles_root.findall(W + "style"):
    name = get_attr(st.find(W + "name"), "val")
    if not name or "list" not in name.lower():
        continue
    sid = get_attr(st, "styleId")
    pPr = st.find(W + "pPr")
    ind = pPr.find(W + "ind") if pPr is not None else None
    print(f"  {name} [{sid}]: indent {fmt_ind(ind)}")

print("\n=== SPACING AFTER PARAGRAPH (non-zero direct) ===")
after_values = Counter()
for p in paras:
    pPr = p.find(W + "pPr")
    sp = pPr.find(W + "spacing") if pPr is not None else None
    if sp is not None and get_attr(sp, "after"):
        after_values[twips_to_pt(get_attr(sp, "after"))] += 1
for val, cnt in sorted(after_values.items(), key=lambda x: -x[1]):
    print(f"  after={val} pt: {cnt} paragraphs")
