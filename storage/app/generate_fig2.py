"""Рисунок 2 — организационно-функциональная структура (ч/б, для печати)."""

from __future__ import annotations

import shutil
import zipfile
from pathlib import Path

import matplotlib.pyplot as plt
import matplotlib.patches as mpatches
from matplotlib.patches import FancyArrowPatch

ROOT = Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom")
OUT = ROOT / "screenshots" / "fig2_org_structure.png"
DOCX = max(
    (p for p in ROOT.glob("*.docx") if "pre_" not in p.name and "backup" not in p.name),
    key=lambda p: p.stat().st_mtime,
)
BACKUP = ROOT / "Объяснительная_записка_pre_fig2.docx"
MEDIA_NAME = "word/media/image2.png"

ROLES = [
    ("Арендатор", "загрузка видео,\nзаявки"),
    ("Оператор", "плейлисты,\nрасписание"),
    ("Администратор", "модерация, отчёты,\nжурнал"),
]

IS_BULLETS = [
    "веб-приложение (Laravel)",
    "СУБД (MySQL)",
    "файловое хранилище медиа",
    "модерация и плейлисты",
    "журнал показов и отчёты",
]


def draw_figure(path: Path, dpi: int = 200) -> None:
    w, h = 1140, 660
    fig, ax = plt.subplots(figsize=(w / 100, h / 100), dpi=dpi)
    ax.set_xlim(0, w)
    ax.set_ylim(0, h)
    ax.axis("off")
    ax.set_facecolor("white")
    fig.patch.set_facecolor("white")

    role_x, role_w, role_h = 40, 300, 115
    is_x, is_w, is_h = 720, 420, 455
    role_cy = [520, 330, 140]

    is_bottom = 105
    is_top = is_bottom + is_h
    pad = 36

    # —— Блок ИС ——
    ax.add_patch(
        mpatches.Rectangle(
            (is_x, is_bottom),
            is_w,
            is_h,
            facecolor="white",
            edgecolor="black",
            linewidth=2.0,
            zorder=3,
        )
    )

    title_y = is_top - 38
    ax.text(
        is_x + is_w / 2,
        title_y,
        "Информационная система\nТРЦ «Европейский»",
        ha="center",
        va="top",
        fontsize=15,
        fontweight="bold",
        family="serif",
        linespacing=1.25,
        zorder=4,
    )

    bullet_y = title_y - 78
    for item in IS_BULLETS:
        ax.text(
            is_x + pad,
            bullet_y,
            f"— {item}",
            ha="left",
            va="top",
            fontsize=13,
            family="serif",
            zorder=4,
        )
        bullet_y -= 31

    # —— Роли и связи ——
    arrow_end = is_x - 10
    for (title, action), cy in zip(ROLES, role_cy):
        ry = cy - role_h / 2
        ax.add_patch(
            mpatches.Rectangle(
                (role_x, ry),
                role_w,
                role_h,
                facecolor="white",
                edgecolor="black",
                linewidth=1.8,
                zorder=3,
            )
        )
        ax.text(
            role_x + role_w / 2,
            cy,
            title,
            ha="center",
            va="center",
            fontsize=17,
            fontweight="bold",
            family="serif",
            zorder=4,
        )

        ax.add_patch(
            FancyArrowPatch(
                (role_x + role_w + 5, cy),
                (arrow_end, cy),
                arrowstyle="<->",
                mutation_scale=16,
                linewidth=1.4,
                color="black",
                zorder=2,
            )
        )
        arrow_start = role_x + role_w + 5
        mid_x = (arrow_start + arrow_end) / 2
        ax.text(
            mid_x,
            cy + 26,
            action,
            ha="center",
            va="bottom",
            fontsize=12,
            family="serif",
            linespacing=1.1,
            zorder=5,
            clip_on=False,
            bbox=dict(boxstyle="square,pad=0.35", facecolor="white", edgecolor="none"),
        )

    path.parent.mkdir(parents=True, exist_ok=True)
    fig.savefig(path, dpi=dpi, facecolor="white", bbox_inches=None, pad_inches=0)
    plt.close(fig)


def replace_in_docx(png_path: Path) -> None:
    if not BACKUP.exists():
        shutil.copy2(DOCX, BACKUP)
    tmp = DOCX.with_suffix(".tmp.docx")
    data = png_path.read_bytes()
    with zipfile.ZipFile(DOCX, "r") as zin, zipfile.ZipFile(tmp, "w", zipfile.ZIP_DEFLATED) as zout:
        for item in zin.infolist():
            content = data if item.filename == MEDIA_NAME else zin.read(item.filename)
            zout.writestr(item, content)
    tmp.replace(DOCX)


def main() -> None:
    draw_figure(OUT)
    print(f"PNG: {OUT}")
    replace_in_docx(OUT)
    print("DOCX updated")


if __name__ == "__main__":
    main()
