"""Рисунок 12 — диаграмма вариантов использования (ч/б, крупный текст)."""

from __future__ import annotations

import shutil
import zipfile
from dataclasses import dataclass
from pathlib import Path

import matplotlib.pyplot as plt
import matplotlib.patches as mpatches
from matplotlib.patches import Circle, Ellipse

ROOT = Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom")
OUT = ROOT / "screenshots" / "usecase.png"
DOCX = max(
    (p for p in ROOT.glob("*.docx") if "pre_" not in p.name and "backup" not in p.name),
    key=lambda p: p.stat().st_mtime,
)
BACKUP = ROOT / "Объяснительная_записка_pre_fig12.docx"
MEDIA_NAME = "word/media/image11.png"

W, H = 1960, 1680
FONT_UC = 14
FONT_ACTOR = 15
FONT_TITLE = 18
FONT_SYS = 16
FONT_LEG = 12

AUTH = "Аутентификация"

TENANT_UC = [
    "Загрузить видеоролик",
    "Подать заявку на экран",
    "Подать заявку на зону",
    "Оплатить размещение",
    "Отслеживать статус",
]

OPERATOR_UC = [
    "Формировать плейлист",
    "Вести расписание",
    "Работать с картой ТРЦ",
    "Импорт пакета показа",
]

ADMIN_UC = [
    "Модерировать контент",
    "Согласовывать заявки",
    "Управлять\nэкранами/зонами",
    "Формировать отчёты",
    "Журнал действий",
]


@dataclass
class UC:
    cx: float
    cy: float
    text: str
    ew: float
    eh: float = 50

    @property
    def top(self) -> float:
        return self.cy + self.eh / 2

    @property
    def bottom(self) -> float:
        return self.cy - self.eh / 2

    @property
    def left(self) -> float:
        return self.cx - self.ew / 2

    @property
    def right(self) -> float:
        return self.cx + self.ew / 2


def _measure_text(fig, ax, text: str, fontsize: float) -> tuple[float, float]:
    """Ширина и высота текста в координатах axes (pt → data через renderer)."""
    fig.canvas.draw()
    renderer = fig.canvas.get_renderer()
    lines = text.split("\n")
    max_w = 0.0
    heights: list[float] = []
    for line in lines:
        t = ax.text(0, 0, line, fontsize=fontsize, family="serif", alpha=0.0)
        bbox = t.get_window_extent(renderer=renderer)
        (x0, y0) = ax.transData.inverted().transform((bbox.x0, bbox.y0))
        (x1, y1) = ax.transData.inverted().transform((bbox.x1, bbox.y1))
        max_w = max(max_w, x1 - x0)
        heights.append(y1 - y0)
        t.remove()
    total_h = sum(heights) + max(0, len(lines) - 1) * 3
    return max_w, total_h


def _uc_size(fig, ax, text: str) -> tuple[float, float]:
    tw, th = _measure_text(fig, ax, text, FONT_UC)
    return tw + 56, th + 34


def _use_case(fig, ax, cx: float, cy: float, text: str) -> UC:
    ew, eh = _uc_size(fig, ax, text)
    eh = max(eh, 52)
    uc = UC(cx, cy, text, ew, eh)
    ax.add_patch(
        Ellipse(
            (cx, cy),
            ew,
            eh,
            facecolor="white",
            edgecolor="black",
            linewidth=1.6,
            zorder=4,
        )
    )
    ax.text(
        cx,
        cy,
        text,
        ha="center",
        va="center",
        fontsize=FONT_UC,
        family="serif",
        linespacing=1.08,
        zorder=5,
        clip_on=True,
    )
    return uc


def _actor(ax, x: float, y: float, name: str, *, side: str) -> tuple[float, float]:
    ax.add_patch(Circle((x, y + 38), 14, fill=False, edgecolor="black", linewidth=1.6, zorder=4))
    ax.plot([x, x], [y + 24, y - 4], color="black", linewidth=1.6, zorder=3)
    ax.plot([x - 22, x + 22], [y + 14, y + 14], color="black", linewidth=1.6, zorder=3)
    ax.plot([x, x - 16], [y - 4, y - 32], color="black", linewidth=1.6, zorder=3)
    ax.plot([x, x + 16], [y - 4, y - 32], color="black", linewidth=1.6, zorder=3)
    ha = "right" if side == "left" else "left"
    tx = x - 26 if side == "left" else x + 26
    ax.text(tx, y - 42, name, ha=ha, va="top", fontsize=FONT_ACTOR, fontweight="bold", family="serif", zorder=5)
    edge_x = x + 26 if side == "left" else x - 26
    return edge_x, y + 8


def _line(ax, pts: list[tuple[float, float]], *, dashed: bool = False) -> None:
    for i in range(len(pts) - 1):
        x1, y1 = pts[i]
        x2, y2 = pts[i + 1]
        ax.plot(
            [x1, x2],
            [y1, y2],
            color="black",
            linewidth=1.25 if dashed else 1.35,
            linestyle="--" if dashed else "-",
            zorder=2,
        )


def _assoc(ax, actor_xy: tuple[float, float], uc: UC, *, actor_side: str) -> None:
    ax_x, ax_y = actor_xy
    if actor_side == "left":
        ux = uc.left
    else:
        ux = uc.right
    uy = uc.cy
    _line(ax, [(ax_x, ax_y), (ux, uy)])


def _include(ax, uc: UC, auth: UC) -> None:
    bus_y = auth.bottom - 18
    _line(ax, [(uc.cx, uc.top), (uc.cx, bus_y), (auth.cx, bus_y), (auth.cx, auth.bottom)], dashed=True)


def draw_figure(path: Path, dpi: int = 200) -> None:
    fig, ax = plt.subplots(figsize=(W / 100, H / 100), dpi=dpi)
    ax.set_xlim(0, W)
    ax.set_ylim(0, H)
    ax.axis("off")
    ax.set_facecolor("white")
    fig.patch.set_facecolor("white")

    ax.text(
        W / 2,
        H - 36,
        "Диаграмма вариантов использования (Use Case)",
        ha="center",
        va="top",
        fontsize=FONT_TITLE,
        fontweight="bold",
        family="serif",
    )

    sys_l, sys_b, sys_w, sys_h = 300, 110, 1360, 1320
    ax.add_patch(
        mpatches.Rectangle(
            (sys_l, sys_b),
            sys_w,
            sys_h,
            fill=False,
            edgecolor="black",
            linewidth=2.0,
            zorder=1,
        )
    )
    ax.text(
        sys_l + 18,
        sys_b + sys_h - 22,
        "ИС АПРТ",
        ha="left",
        va="top",
        fontsize=FONT_SYS,
        fontweight="bold",
        family="serif",
    )

    auth = _use_case(fig, ax, sys_l + sys_w / 2, sys_b + sys_h - 95, AUTH)

    left_x = sys_l + 250
    right_x = sys_l + sys_w - 250
    y_start = sys_b + sys_h - 250
    y_step = 98

    tenant_cases: list[UC] = []
    for i, text in enumerate(TENANT_UC):
        tenant_cases.append(_use_case(fig, ax, left_x, y_start - i * y_step, text))

    op_y_start = sys_b + 430
    op_step = 92
    operator_cases: list[UC] = []
    for i, text in enumerate(OPERATOR_UC):
        operator_cases.append(_use_case(fig, ax, left_x, op_y_start - i * op_step, text))

    admin_cases: list[UC] = []
    for i, text in enumerate(ADMIN_UC):
        admin_cases.append(_use_case(fig, ax, right_x, y_start - i * y_step, text))

    import_uc = operator_cases[-1]

    actor_tenant = _actor(ax, 110, 1180, "Арендатор", side="left")
    actor_operator = _actor(ax, 110, 520, "Оператор", side="left")
    actor_admin = _actor(ax, W - 110, 1180, "Администратор", side="right")
    actor_ext = _actor(ax, W - 110, 520, "Смежная система", side="right")

    for uc in tenant_cases:
        _assoc(ax, actor_tenant, uc, actor_side="left")
    for uc in operator_cases[:-1]:
        _assoc(ax, actor_operator, uc, actor_side="left")
    _assoc(ax, actor_operator, import_uc, actor_side="left")
    for uc in admin_cases:
        _assoc(ax, actor_admin, uc, actor_side="right")
    _assoc(ax, actor_ext, import_uc, actor_side="right")

    all_uc = tenant_cases + operator_cases + admin_cases
    for uc in all_uc:
        if uc.text != AUTH:
            _include(ax, uc, auth)

    # Легенда
    leg_y = 52
    ax.plot([120, 220], [leg_y, leg_y], color="black", linewidth=1.35)
    ax.text(240, leg_y, "— ассоциация актора с вариантом использования", ha="left", va="center", fontsize=FONT_LEG, family="serif")
    ax.plot([980, 1080], [leg_y, leg_y], color="black", linewidth=1.25, linestyle="--")
    ax.text(
        1100,
        leg_y,
        "— <<include>> (выполняется после аутентификации)",
        ha="left",
        va="center",
        fontsize=FONT_LEG,
        family="serif",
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
