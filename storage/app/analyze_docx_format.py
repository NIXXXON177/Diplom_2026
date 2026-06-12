import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path
from collections import Counter, defaultdict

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


def get_attr(el, name):
    if el is None:
        return None
    return el.get(W + name) or el.get(name)


with zipfile.ZipFile(doc) as z:
    doc_xml = z.read("word/document.xml")
    styles_xml = z.read("word/styles.xml") if "word/styles.xml" in z.namelist() else None

root = ET.fromstring(doc_xml)
styles_root = ET.fromstring(styles_xml) if styles_xml else None

print("FILE:", doc.name)
print("=" * 60)

sects = root.findall(".//" + W + "sectPr")
print(f"SECTIONS: {len(sects)}")
for i, sect in enumerate(sects):
    pgSz = sect.find(W + "pgSz")
    pgMar = sect.find(W + "pgMar")
    if pgSz is not None:
        w, h = get_attr(pgSz, "w"), get_attr(pgSz, "h")
        print(
            f"  Section {i + 1} page: {twips_to_cm(w)} x {twips_to_cm(h)} cm "
            f"(A4 expected 21.0 x 29.7)"
        )
    if pgMar is not None:
        top = twips_to_cm(get_attr(pgMar, "top"))
        bottom = twips_to_cm(get_attr(pgMar, "bottom"))
        left = twips_to_cm(get_attr(pgMar, "left"))
        right = twips_to_cm(get_attr(pgMar, "right"))
        header = twips_to_cm(get_attr(pgMar, "header"))
        footer = twips_to_cm(get_attr(pgMar, "footer"))
        gutter = twips_to_cm(get_attr(pgMar, "gutter"))
        print(
            f"  Margins cm: top={top}, bottom={bottom}, left={left}, "
            f"right={right}, gutter={gutter}, header={header}, footer={footer}"
        )

style_info = {}
if styles_root:
    for st in styles_root.findall(W + "style"):
        sid = get_attr(st, "styleId")
        stype = get_attr(st, "type")
        name_el = st.find(W + "name")
        name = get_attr(name_el, "val") if name_el is not None else sid
        based_on = st.find(W + "basedOn")
        next_el = st.find(W + "next")
        pPr = st.find(W + "pPr")
        rPr = st.find(W + "rPr")
        info = {
            "type": stype,
            "name": name,
            "basedOn": get_attr(based_on, "val") if based_on is not None else None,
            "next": get_attr(next_el, "val") if next_el is not None else None,
        }
        if pPr is not None:
            jc = pPr.find(W + "jc")
            ind = pPr.find(W + "ind")
            sp = pPr.find(W + "spacing")
            ol = pPr.find(W + "outlineLvl")
            if jc is not None:
                info["jc"] = get_attr(jc, "val")
            if ind is not None:
                info["ind"] = {
                    k: get_attr(ind, k)
                    for k in ["left", "right", "firstLine", "hanging"]
                    if get_attr(ind, k)
                }
            if sp is not None:
                info["spacing"] = {
                    k: get_attr(sp, k)
                    for k in [
                        "before",
                        "after",
                        "line",
                        "lineRule",
                        "beforeAutospacing",
                        "afterAutospacing",
                    ]
                    if get_attr(sp, k)
                }
            if ol is not None:
                info["outlineLvl"] = get_attr(ol, "val")
        if rPr is not None:
            rfonts = rPr.find(W + "rFonts")
            sz = rPr.find(W + "sz")
            b = rPr.find(W + "b")
            if rfonts is not None:
                info["font"] = get_attr(rfonts, "ascii") or get_attr(rfonts, "hAnsi")
            if sz is not None:
                info["size_pt"] = twips_to_pt(get_attr(sz, "val"))
            if b is not None:
                info["bold"] = get_attr(b, "val") != "0"
        style_info[sid] = info

print("\nKEY STYLES:")
for target in [
    "Normal",
    "Heading 1",
    "Heading 2",
    "Heading 3",
    "Title",
    "TOC 1",
    "TOC 2",
    "Caption",
    "List Paragraph",
    "No Spacing",
    "Header",
    "Footer",
]:
    found = None
    for sid, v in style_info.items():
        if v.get("name") == target:
            found = (sid, v)
            break
    if found:
        sid, v = found
        print(f"  {target} [{sid}]:")
        for k in ["font", "size_pt", "bold", "jc", "ind", "spacing", "outlineLvl", "basedOn"]:
            if k in v:
                val = v[k]
                if k == "ind" and val:
                    val = {
                        kk: f"{twips_to_cm(vv)}cm" if kk in ("left", "firstLine", "hanging", "right") else vv
                        for kk, vv in val.items()
                    }
                if k == "spacing" and val:
                    val = {
                        kk: f"{twips_to_pt(vv)}pt" if kk in ("before", "after") else vv
                        for kk, vv in val.items()
                    }
                print(f"    {k}: {val}")

paras = root.findall(".//" + W + "body/" + W + "p")
print(f"\nPARAGRAPHS IN BODY: {len(paras)}")

style_usage = Counter()
spacing_effective = Counter()
ind_effective = Counter()
jc_effective = Counter()
font_sizes = Counter()
line_rules = Counter()

heading_samples = []


def resolve_style(sid):
    """Merge style chain for pPr properties."""
    merged = {"spacing": {}, "ind": {}, "jc": None, "font": None, "size_pt": None}
    seen = set()
    while sid and sid not in seen:
        seen.add(sid)
        st = style_info.get(sid, {})
        for k in ["spacing", "ind"]:
            if k in st:
                merged[k] = {**st[k], **merged[k]}
        if st.get("jc") and not merged["jc"]:
            merged["jc"] = st["jc"]
        if st.get("font") and not merged["font"]:
            merged["font"] = st["font"]
        if st.get("size_pt") and not merged["size_pt"]:
            merged["size_pt"] = st["size_pt"]
        sid = st.get("basedOn")
    return merged


for p in paras:
    pPr = p.find(W + "pPr")
    pStyle = pPr.find(W + "pStyle") if pPr is not None else None
    sid = get_attr(pStyle, "val") if pStyle is not None else "Normal"
    style_usage[sid] += 1

    texts = [t.text or "" for t in p.iter(W + "t")]
    text = "".join(texts).strip()

    base = resolve_style(sid if sid != "Normal" else "a0")  # fallback
    # direct overrides
    sp_el = pPr.find(W + "spacing") if pPr is not None else None
    ind_el = pPr.find(W + "ind") if pPr is not None else None
    jc_el = pPr.find(W + "jc") if pPr is not None else None

    sp = dict(base.get("spacing") or {})
    if sp_el is not None:
        for k in ["before", "after", "line", "lineRule"]:
            v = get_attr(sp_el, k)
            if v:
                sp[k] = v

    ind = dict(base.get("ind") or {})
    if ind_el is not None:
        for k in ["left", "firstLine", "hanging", "right"]:
            v = get_attr(ind_el, k)
            if v:
                ind[k] = v

    jc = get_attr(jc_el, "val") if jc_el is not None else base.get("jc") or "both"

    key_sp = (
        sp.get("before"),
        sp.get("after"),
        sp.get("line"),
        sp.get("lineRule"),
    )
    spacing_effective[key_sp] += 1

    key_ind = (ind.get("left"), ind.get("firstLine"), ind.get("hanging"))
    ind_effective[key_ind] += 1
    jc_effective[jc] += 1

    if sid in ("2", "3", "4", "Heading1", "Heading2", "Heading3") or (
        text and text[0].isdigit() and "." in text[:6]
    ):
        if len(heading_samples) < 8 and text:
            heading_samples.append((sid, text[:70], key_sp, key_ind, jc))

    for r in p.findall(W + "r"):
        rPr = r.find(W + "rPr")
        if rPr is not None:
            sz = rPr.find(W + "sz")
            if sz is not None:
                font_sizes[get_attr(sz, "val")] += 1

print("\nSTYLE USAGE (top 20):")
for sid, cnt in style_usage.most_common(20):
    sn = style_info.get(sid, {}).get("name", sid)
    print(f"  {cnt:4d}  {sid} ({sn})")

print("\nJUSTIFICATION (effective):")
for k, v in jc_effective.most_common():
    print(f"  {k}: {v}")

print("\nFONT SIZES in runs:")
for sz, cnt in sorted(font_sizes.items(), key=lambda x: -x[1])[:12]:
    print(f"  {twips_to_pt(sz)} pt: {cnt} runs")

print("\nLINE SPACING (effective, top combos):")
for key, cnt in spacing_effective.most_common(12):
    b, a, line, rule = key
    bpt = twips_to_pt(b) if b else 0
    apt = twips_to_pt(a) if a else 0
    if line and rule == "auto":
        mult = round(int(line) / 240, 2) if line else None
        line_desc = f"auto x{mult}"
    elif line and rule == "exact":
        line_desc = f"exact {twips_to_pt(line)}pt"
    else:
        line_desc = str(line)
    print(f"  [{cnt:4d}x] before={bpt}pt after={apt}pt line={line_desc}")

print("\nINDENTS (effective, top combos):")
for key, cnt in ind_effective.most_common(10):
    l, fl, h = key
    print(
        f"  [{cnt:4d}x] left={twips_to_cm(l)}cm "
        f"firstLine={twips_to_cm(fl)}cm hanging={twips_to_cm(h)}cm"
    )

print("\nHEADING SAMPLES:")
for item in heading_samples:
    sid, text, sp, ind, jc = item
    print(f"  [{sid}] {text}")
    print(
        f"    sp: before={twips_to_pt(sp[0])} after={twips_to_pt(sp[1])} "
        f"line={sp[2]} rule={sp[3]}"
    )
    print(
        f"    ind: left={twips_to_cm(ind[0])} firstLine={twips_to_cm(ind[1])} "
        f"hanging={twips_to_cm(ind[2])} jc={jc}"
    )

# Default Normal style id in Russian Word is often 'a0' or similar
for sid, v in style_info.items():
    if v.get("name") == "Normal" and v.get("type") == "paragraph":
        print("\nNORMAL STYLE FULL:")
        print(f"  id={sid}")
        for k, val in v.items():
            if k == "ind" and val:
                val = {kk: f"{twips_to_cm(vv)}cm" for kk, vv in val.items()}
            if k == "spacing" and val:
                val = {
                    kk: f"{twips_to_pt(vv)}pt" if kk in ("before", "after") else vv
                    for kk, vv in val.items()
                }
            print(f"  {k}: {val}")
