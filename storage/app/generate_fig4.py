"""Рисунок 4 — функциональная модель основного процесса (ч/б, для печати)."""

from __future__ import annotations

import shutil
import zipfile
from pathlib import Path

import matplotlib.pyplot as plt
import matplotlib.patches as mpatches
from matplotlib.patches import FancyArrowPatch

ROOT = Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom")
OUT = ROOT / "screenshots" / "fig4_functional_model.png"
DOCX = max(
    (p for p in ROOT.glob("*.docx") if "pre_" not in p.name and "backup" not in p.name),
    key=lambda p: p.stat().st_mtime,
)
BACKUP = ROOT / "Объяснительная_записка_pre_fig4.docx"
MEDIA_NAME = "word/media/image4.png"

W, H = 1380, 520
BOX_W, BOX_H = 290, 96
GAP = 36
FONT = 13

# Верхний ряд слева направо, нижний — справа налево (змейка)
STEPS = [
    "Регистрация /\nзагрузка видео",
    "Модерация\nмедиаконтента",
    "Заявка\n(бронирование показа)",
    "Формирование\nплейлиста",
    "Расписание\nпоказов",
    "Журнал фактических\nпоказов",
    "Отчёт /\nаналитика",
    "Заявка на зону\n(мероприятие)",
]


def _box(ax, cx: float, cy: float, text: str) -> tuple[float, float, float, float]:
    x, y = cx - BOX_W / 2, cy - BOX_H / 2
    ax.add_patch(
        mpatches.Rectangle(
            (x, y),
            BOX_W,
            BOX_H,
            facecolor="white",
            edgecolor="black",
            linewidth=1.8,
            zorder=3,
        )
    )
    ax.text(
        cx,
        cy,
        text,
        ha="center",
        va="center",
        fontsize=FONT,
        family="serif",
        linespacing=1.15,
        zorder=4,
    )
    return x, y, BOX_W, BOX_H


def _arrow(ax, x1: float, y1: float, x2: float, y2: float) -> None:
    ax.add_patch(
        FancyArrowPatch(
            (x1, y1),
            (x2, y2),
            arrowstyle="-|>",
            mutation_scale=14,
            linewidth=1.4,
            color="black",
            shrinkA=2,
            shrinkB=2,
            zorder=2,
        )
    )


def _label(ax, x: float, y: float, text: str) -> None:
    ax.text(
        x,
        y,
        text,
        ha="center",
        va="center",
        fontsize=11,
        family="serif",
        zorder=5,
        bbox=dict(boxstyle="square,pad=0.25", facecolor="white", edgecolor="none"),
    )


def draw_figure(path: Path, dpi: int = 200) -> None:
    fig, ax = plt.subplots(figsize=(W / 100, H / 100), dpi=dpi)
    ax.set_xlim(0, W)
    ax.set_ylim(0, H)
    ax.axis("off")
    ax.set_facecolor("white")
    fig.patch.set_facecolor("white")

    col_w = BOX_W + GAP
    x_cols = [40 + BOX_W / 2 + i * col_w for i in range(4)]
    y_top = 360
    y_bot = 150

    centers: list[tuple[float, float]] = []
    for i in range(4):
        centers.append((x_cols[i], y_top))
    for i in range(4):
        centers.append((x_cols[3 - i], y_bot))

    for (cx, cy), text in zip(centers, STEPS):
        _box(ax, cx, cy, text)

    pad = 8

    # Верхний ряд: 1 → 2 → 3 → 4
    for i in range(3):
        x1 = centers[i][0] + BOX_W / 2 + pad
        x2 = centers[i + 1][0] - BOX_W / 2 - pad
        y = y_top
        _arrow(ax, x1, y, x2, y)

    # 4 ↓ 5
    _arrow(
        ax,
        centers[3][0],
        centers[3][1] - BOX_H / 2 - pad,
        centers[4][0],
        centers[4][1] + BOX_H / 2 + pad,
    )

    # Нижний ряд: 5 → 6 → 7 → 8 (стрелки влево)
    for i in range(4, 7):
        x1 = centers[i][0] - BOX_W / 2 - pad
        x2 = centers[i + 1][0] + BOX_W / 2 + pad
        y = y_bot
        _arrow(ax, x1, y, x2, y)

    # Подпись потока данных между отчётом и заявкой на зону
    mid_x = (centers[6][0] + centers[7][0]) / 2
    _label(ax, mid_x, y_bot + BOX_H / 2 + 28, "сведения о зонах")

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
