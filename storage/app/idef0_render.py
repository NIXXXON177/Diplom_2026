"""
Генератор диаграмм IDEF0 в стиле дипломных работ:
прямоугольные блоки, стрелки с закруглёнными (тупыми) изломами 90°.
"""

from __future__ import annotations

import math
import textwrap
from dataclasses import dataclass, field
from pathlib import Path
from typing import Literal

Side = Literal["left", "right", "top", "bottom"]

FONT = "Times New Roman, Times, serif"
FONT_SIZE = 13
BOX_STROKE = 1.4
ARROW_STROKE = 1.2
CORNER_R = 14
ARROW_MARKER = 8


@dataclass
class Box:
    x: float
    y: float
    w: float
    h: float
    title: str
    number: str = ""

    @property
    def left(self) -> float:
        return self.x

    @property
    def right(self) -> float:
        return self.x + self.w

    @property
    def top(self) -> float:
        return self.y

    @property
    def bottom(self) -> float:
        return self.y + self.h

    @property
    def cx(self) -> float:
        return self.x + self.w / 2

    @property
    def cy(self) -> float:
        return self.y + self.h / 2

    def point(self, side: Side, t: float = 0.5) -> tuple[float, float]:
        t = max(0.05, min(0.95, t))
        if side == "left":
            return (self.left, self.top + self.h * t)
        if side == "right":
            return (self.right, self.top + self.h * t)
        if side == "top":
            return (self.left + self.w * t, self.top)
        return (self.left + self.w * t, self.bottom)


@dataclass
class Arrow:
    points: list[tuple[float, float]]
    label: str = ""
    label_at: int | None = None
    label_pos: tuple[float, float] | None = None
    label_ha: str = "center"
    label_va: str = "bottom"
    arrow_end: bool = True
    sharp: bool = False


@dataclass
class Diagram:
    width: float
    height: float
    title: str = ""
    boxes: list[Box] = field(default_factory=list)
    arrows: list[Arrow] = field(default_factory=list)


def rounded_path(points: list[tuple[float, float]], radius: float = CORNER_R) -> str:
    if len(points) < 2:
        return ""
    if len(points) == 2:
        x0, y0 = points[0]
        x1, y1 = points[1]
        return f"M {x0:.1f},{y0:.1f} L {x1:.1f},{y1:.1f}"

    parts = [f"M {points[0][0]:.1f},{points[0][1]:.1f}"]
    for i in range(1, len(points) - 1):
        p0, p1, p2 = points[i - 1], points[i], points[i + 1]
        v1 = (p1[0] - p0[0], p1[1] - p0[1])
        v2 = (p2[0] - p1[0], p2[1] - p1[1])
        len1 = math.hypot(*v1) or 1.0
        len2 = math.hypot(*v2) or 1.0
        r = min(radius, len1 / 2, len2 / 2)
        p1a = (p1[0] - v1[0] / len1 * r, p1[1] - v1[1] / len1 * r)
        p1b = (p1[0] + v2[0] / len2 * r, p1[1] + v2[1] / len2 * r)
        parts.append(f"L {p1a[0]:.1f},{p1a[1]:.1f}")
        parts.append(f"Q {p1[0]:.1f},{p1[1]:.1f} {p1b[0]:.1f},{p1b[1]:.1f}")
    parts.append(f"L {points[-1][0]:.1f},{points[-1][1]:.1f}")
    return " ".join(parts)


def sharp_path(points: list[tuple[float, float]]) -> str:
    if not points:
        return ""
    parts = [f"M {points[0][0]:.1f},{points[0][1]:.1f}"]
    for x, y in points[1:]:
        parts.append(f"L {x:.1f},{y:.1f}")
    return " ".join(parts)


def arrow_path(arrow: Arrow) -> str:
    return sharp_path(arrow.points) if arrow.sharp else rounded_path(arrow.points)


def h_route(x0: float, y0: float, x1: float, y1: float, bend_x: float | None = None) -> list[tuple[float, float]]:
    if abs(y0 - y1) < 1:
        return [(x0, y0), (x1, y1)]
    bx = bend_x if bend_x is not None else (x0 + x1) / 2
    return [(x0, y0), (bx, y0), (bx, y1), (x1, y1)]


def elbow_right_down(x0: float, y0: float, x1: float, y1: float, overshoot: float = 28) -> list[tuple[float, float]]:
    """Выход вправо, излом вниз, вход слева — как в примере диплома."""
    return [(x0, y0), (x0 + overshoot, y0), (x0 + overshoot, y1), (x1, y1)]


def wrap_lines(text: str, width: int = 22) -> list[str]:
    lines: list[str] = []
    for chunk in text.split("\n"):
        lines.extend(textwrap.wrap(chunk, width=width) or [""])
    return lines


def svg_box(box: Box) -> str:
    lines = wrap_lines(box.title, 24 if box.w > 160 else 18)
    line_h = 16
    text_y = box.cy - (len(lines) - 1) * line_h / 2
    tspans = "".join(
        f'<tspan x="{box.cx:.1f}" dy="{line_h if i else 0}">{line}</tspan>'
        for i, line in enumerate(lines)
    )
    num = ""
    if box.number:
        num = (
            f'<text x="{box.right - 10:.1f}" y="{box.bottom - 8:.1f}" '
            f'text-anchor="end" font-family="{FONT}" font-size="12">{box.number}</text>'
        )
    return (
        f'<rect x="{box.x:.1f}" y="{box.y:.1f}" width="{box.w:.1f}" height="{box.h:.1f}" '
        f'fill="white" stroke="black" stroke-width="{BOX_STROKE}"/>'
        f'<text x="{box.cx:.1f}" y="{text_y:.1f}" text-anchor="middle" '
        f'font-family="{FONT}" font-size="{FONT_SIZE}">{tspans}</text>{num}'
    )


def _label_anchor(ha: str) -> str:
    return {"left": "start", "right": "end", "center": "middle"}.get(ha, "middle")


def _label_coords(arrow: Arrow) -> tuple[float, float, str, str]:
    if arrow.label_pos:
        return (*arrow.label_pos, arrow.label_ha, arrow.label_va)
    idx = arrow.label_at if arrow.label_at is not None else max(0, len(arrow.points) - 2)
    idx = min(idx, len(arrow.points) - 1)
    lx, ly = arrow.points[idx]
    if idx + 1 < len(arrow.points):
        nx, ny = arrow.points[idx + 1]
        lx, ly = (lx + nx) / 2, (ly + ny) / 2
        if abs(ny - ly) < 0.1:
            ly -= 8
        elif abs(nx - lx) < 0.1:
            lx -= 6 if nx > lx else 6
    return lx, ly, arrow.label_ha, arrow.label_va


def svg_arrow(arrow: Arrow) -> str:
    path = arrow_path(arrow)
    marker = ' marker-end="url(#arrowhead)"' if arrow.arrow_end else ""
    label_svg = ""
    if arrow.label:
        lx, ly, ha, va = _label_coords(arrow)
        dy = {"top": -4, "bottom": 12, "center": 4}.get(va, 8)
        label_svg = (
            f'<text x="{lx:.1f}" y="{ly + dy:.1f}" text-anchor="{_label_anchor(ha)}" '
            f'font-family="{FONT}" font-size="12">{arrow.label}</text>'
        )
    return (
        f'<path d="{path}" fill="none" stroke="black" stroke-width="{ARROW_STROKE}"{marker}/>{label_svg}'
    )


def render_svg(diagram: Diagram) -> str:
    defs = (
        '<defs>'
        f'<marker id="arrowhead" markerWidth="{ARROW_MARKER}" markerHeight="{ARROW_MARKER}" '
        f'refX="{ARROW_MARKER - 1}" refY="{ARROW_MARKER / 2}" orient="auto">'
        f'<path d="M0,0 L{ARROW_MARKER},{ARROW_MARKER / 2} L0,{ARROW_MARKER} Z" fill="black"/>'
        "</marker></defs>"
    )
    body = ""
    if diagram.title:
        body += (
            f'<text x="{diagram.width / 2:.1f}" y="28" text-anchor="middle" '
            f'font-family="{FONT}" font-size="14">{diagram.title}</text>'
        )
    body += "".join(svg_arrow(a) for a in diagram.arrows)
    body += "".join(svg_box(b) for b in diagram.boxes)
    return (
        f'<?xml version="1.0" encoding="UTF-8"?>\n'
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{diagram.width:.0f}" '
        f'height="{diagram.height:.0f}" viewBox="0 0 {diagram.width:.0f} {diagram.height:.0f}">'
        f"{defs}{body}</svg>"
    )


def build_context_a0() -> Diagram:
    """Контекстная диаграмма A-0 для ИС АПРТ."""
    d = Diagram(width=920, height=520)
    box = Box(310, 190, 300, 90, "Планирование и управление\nрекламным трафиком\nТРЦ «Европейский»", "A0")
    d.boxes.append(box)

    inputs = [
        (70, 150, "Заявки арендаторов"),
        (70, 210, "Видеоролики"),
        (70, 270, "Данные об экранах\nи зонах"),
    ]
    for x, y, label in inputs:
        d.arrows.append(Arrow(h_route(x, y, box.left, y), label, label_at=1))

    outputs = [
        (820, 160, "Плейлисты"),
        (820, 210, "Расписание"),
        (820, 260, "Отчётность"),
        (820, 310, "Счета"),
    ]
    for x, y, label in outputs:
        d.arrows.append(Arrow(h_route(box.right, y, x, y), label, label_at=1))

    controls = [
        (360, 55, "Регламенты ТРЦ"),
        (520, 55, "Требования к контенту"),
    ]
    for x, y, label in controls:
        d.arrows.append(
            Arrow([(x, y), (x, box.top)], label, label_at=0, arrow_end=False)
        )

    mech_y = 430
    d.arrows.append(
        Arrow(
            [(120, mech_y), (800, mech_y)],
            "Персонал ТРЦ и ИС АПРТ (Laravel)",
            label_at=1,
            arrow_end=False,
        )
    )
    for tx in (box.cx - 80, box.cx, box.cx + 80):
        d.arrows.append(Arrow([(tx, mech_y), (tx, box.bottom)], arrow_end=False))
    return d


def _sharp(*args, **kwargs) -> Arrow:
    """Стрелка IDEF0 с острыми изломами 90°."""
    return Arrow(*args, **kwargs, sharp=True)


def build_decomposition_a0() -> Diagram:
    """
    Декомпозиция A0 — рисунок 7.
    Лесенка A1→A2→A3→A4, короткие ICOM-стрелки, острые изломы.
    """
    d = Diagram(
        width=940,
        height=560,
        title="Декомпозиция A0 — основные функции ИС АПРТ (IDEF0)",
    )

    b1 = Box(55, 80, 220, 68, "Модерировать\nконтент", "A1")
    b2 = Box(320, 185, 220, 68, "Обрабатывать\nзаявки", "A2")
    b3 = Box(585, 290, 255, 68, "Формировать плейлисты\nи расписание", "A3")
    b4 = Box(320, 405, 230, 68, "Вести учёт\nи отчётность", "A4")
    d.boxes.extend([b1, b2, b3, b4])

    def control_stub(box: Box, label: str) -> None:
        x = box.cx
        y0 = box.top - 24
        d.arrows.append(
            _sharp(
                [(x, y0), (x, box.top)],
                label,
                label_pos=(x, y0 - 5),
                label_va="bottom",
                arrow_end=False,
            )
        )

    def mechanism_stub(box: Box, label: str, offset_x: float = 0) -> None:
        x = box.cx + offset_x
        y1 = box.bottom + 20
        d.arrows.append(
            _sharp(
                [(x, box.bottom), (x, y1)],
                label,
                label_pos=(x, y1 + 11),
                label_va="top",
                arrow_end=False,
            )
        )

    # —— Входы (слева, только A1) ——
    for y, label in [(b1.cy - 16, "Видеоролики"), (b1.cy + 14, "Заявки")]:
        d.arrows.append(
            _sharp(
                [(18, y), (b1.left, y)],
                label,
                label_pos=(28, y - 11),
                label_ha="left",
            )
        )

    # —— Основной поток A1 → A2 → A3 ——
    y_flow_12 = b1.cy + 4
    d.arrows.append(
        _sharp(
            elbow_right_down(b1.right, y_flow_12, b2.left, b2.cy - 10, 38),
            "Одобренные ролики",
            label_pos=(b1.right + 55, y_flow_12 - 13),
        )
    )

    y_flow_23 = b2.cy + 4
    d.arrows.append(
        _sharp(
            elbow_right_down(b2.right, y_flow_23, b3.left, b3.cy - 10, 38),
            "Подтверждённые брони",
            label_pos=(b2.right + 55, y_flow_23 - 13),
        )
    )

    # —— A3 → A4: вниз, влево по «коридору», вниз в A4 ——
    corridor_y = b4.top - 16
    d.arrows.append(
        _sharp(
            [
                (b3.cx, b3.bottom),
                (b3.cx, corridor_y),
                (b4.cx, corridor_y),
                (b4.cx, b4.top),
            ],
            "Эфирные данные",
            label_pos=((b3.cx + b4.cx) / 2, corridor_y - 13),
        )
    )

    # —— Выходы системы (горизонтально вправо) ——
    d.arrows.append(
        _sharp(
            [(b3.right, b3.cy + 10), (900, b3.cy + 10)],
            "Плейлисты, расписание",
            label_pos=(745, b3.cy + 26),
        )
    )
    d.arrows.append(
        _sharp(
            [(b4.right, b4.cy), (900, b4.cy)],
            "Отчёты, счета",
            label_pos=(745, b4.cy + 18),
        )
    )

    # —— Управление (короткие стрелки сверху) ——
    control_stub(b1, "Регламенты")
    control_stub(b2, "Регламенты")
    control_stub(b3, "Тех. требования")
    control_stub(b4, "Политика учёта")

    # —— Механизмы (короткие стрелки снизу) ——
    mechanism_stub(b1, "Администратор")
    mechanism_stub(b2, "Админ/арендатор")
    mechanism_stub(b3, "Оператор", offset_x=-25)
    mechanism_stub(b4, "Админ/система", offset_x=20)

    return d


def _mpl_path_from_points(points: list[tuple[float, float]], sharp: bool = False, radius: float = CORNER_R):
    """Matplotlib Path: острые или закруглённые изломы."""
    from matplotlib.path import Path

    if len(points) < 2:
        return None
    if sharp or len(points) == 2:
        codes = [Path.MOVETO] + [Path.LINETO] * (len(points) - 1)
        return Path(points, codes)

    import numpy as np

    verts = [points[0]]
    codes = [Path.MOVETO]
    for i in range(1, len(points) - 1):
        p0, p1, p2 = points[i - 1], points[i], points[i + 1]
        v1 = np.array([p1[0] - p0[0], p1[1] - p0[1]], dtype=float)
        v2 = np.array([p2[0] - p1[0], p2[1] - p1[1]], dtype=float)
        len1 = np.linalg.norm(v1) or 1.0
        len2 = np.linalg.norm(v2) or 1.0
        r = min(radius, len1 / 2, len2 / 2)
        p1a = p1 - v1 / len1 * r
        p1b = p1 + v2 / len2 * r
        verts.extend([tuple(p1a), tuple(p1), tuple(p1b)])
        codes.extend([Path.LINETO, Path.CURVE3, Path.CURVE3])
    verts.append(points[-1])
    codes.append(Path.LINETO)
    return Path(verts, codes)


def export_png(diagram: Diagram, path: Path, dpi: int = 180) -> None:
    import matplotlib.pyplot as plt
    import matplotlib.patches as mpatches
    from matplotlib.patches import PathPatch, Rectangle

    fig, ax = plt.subplots(figsize=(diagram.width / 72, diagram.height / 72), dpi=dpi)
    ax.set_xlim(0, diagram.width)
    ax.set_ylim(diagram.height, 0)
    ax.axis("off")
    ax.set_facecolor("white")
    fig.patch.set_facecolor("white")

    if diagram.title:
        ax.text(
            diagram.width / 2,
            24,
            diagram.title,
            ha="center",
            va="center",
            fontsize=14,
            family="serif",
        )

    # 1) Сначала стрелки
    for arrow in diagram.arrows:
        mpl_path = _mpl_path_from_points(arrow.points, sharp=arrow.sharp)
        if mpl_path is None:
            continue
        ax.add_patch(
            PathPatch(
                mpl_path,
                facecolor="none",
                edgecolor="black",
                linewidth=ARROW_STROKE,
            )
        )
        if arrow.arrow_end:
            x0, y0 = arrow.points[-2]
            x1, y1 = arrow.points[-1]
            ax.annotate(
                "",
                xy=(x1, y1),
                xytext=(x0, y0),
                arrowprops=dict(arrowstyle="-|>", color="black", lw=0, mutation_scale=12),
            )

    # 2) Блоки поверх линий (закрывают проходящие через них стрелки)
    for box in diagram.boxes:
        ax.add_patch(
            Rectangle(
                (box.x, box.y),
                box.w,
                box.h,
                fill=True,
                facecolor="white",
                edgecolor="black",
                linewidth=BOX_STROKE,
                zorder=3,
            )
        )
        ax.text(
            box.cx,
            box.cy,
            box.title,
            ha="center",
            va="center",
            fontsize=FONT_SIZE,
            family="serif",
            linespacing=1.25,
            zorder=4,
        )
        if box.number:
            ax.text(
                box.right - 8,
                box.bottom - 6,
                box.number,
                ha="right",
                va="bottom",
                fontsize=12,
                family="serif",
                zorder=4,
            )

    # 3) Подписи стрелок — последними
    for arrow in diagram.arrows:
        if not arrow.label:
            continue
        lx, ly, ha, va = _label_coords(arrow)
        ax.text(
            lx,
            ly,
            arrow.label,
            ha=ha,
            va=va,
            fontsize=11,
            family="serif",
            zorder=5,
            bbox=dict(boxstyle="round,pad=0.15", facecolor="white", edgecolor="none", alpha=0.85),
        )

    path.parent.mkdir(parents=True, exist_ok=True)
    fig.savefig(path, bbox_inches="tight", pad_inches=0.05, facecolor="white")
    plt.close(fig)


def generate_all(out_dir: Path) -> None:
    out_dir.mkdir(parents=True, exist_ok=True)
    diagrams = {
        "idef0_context": build_context_a0(),
        "idef0_a0": build_decomposition_a0(),
    }
    for name, diagram in diagrams.items():
        svg_path = out_dir / f"{name}.svg"
        svg_path.write_text(render_svg(diagram), encoding="utf-8")
        print(f"SVG: {svg_path}")
        png_path = out_dir / f"{name}.png"
        export_png(diagram, png_path)
        print(f"PNG: {png_path}")


if __name__ == "__main__":
    root = Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom")
    generate_all(root / "screenshots")
