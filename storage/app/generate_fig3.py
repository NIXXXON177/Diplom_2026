"""Рисунок 3 — инфологическая модель (ч/б, для печати)."""

from __future__ import annotations

import shutil
import zipfile
from dataclasses import dataclass
from pathlib import Path

import matplotlib.pyplot as plt
import matplotlib.patches as mpatches

ROOT = Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom")
OUT = ROOT / "screenshots" / "fig3_infological.png"
DOCX = max(
    (p for p in ROOT.glob("*.docx") if "pre_" not in p.name and "backup" not in p.name),
    key=lambda p: p.stat().st_mtime,
)
BACKUP = ROOT / "Объяснительная_записка_pre_fig3.docx"
MEDIA_NAME = "word/media/image3.png"

W, H = 1580, 1260
EH = 46
FONT_ENTITY = 11
FONT_CARD = 11

WIDTH_OVERRIDES = {
    "ScreenBooking": 172,
    "PlaylistItem": 158,
    "ZoneBooking": 168,
    "TrafficLog": 138,
}


@dataclass
class Node:
    name: str
    cx: float
    cy: float
    w: float
    h: float = EH

    @property
    def left(self) -> float:
        return self.cx - self.w / 2

    @property
    def right(self) -> float:
        return self.cx + self.w / 2

    @property
    def top(self) -> float:
        return self.cy + self.h / 2

    @property
    def bottom(self) -> float:
        return self.cy - self.h / 2


def _box_width(name: str) -> float:
    if name in WIDTH_OVERRIDES:
        return WIDTH_OVERRIDES[name]
    return max(len(name) * 9.5 + 34, 100)


OFF = 10  # отступ подписи кратности от линии / рамки


def _seg(ax, pts: list[tuple[float, float]], dashed: bool = False) -> None:
    for i in range(len(pts) - 1):
        x1, y1 = pts[i]
        x2, y2 = pts[i + 1]
        ax.plot(
            [x1, x2],
            [y1, y2],
            color="black",
            linewidth=1.3,
            linestyle="--" if dashed else "-",
            solid_capstyle="butt",
            zorder=12,
        )


def _card(ax, x: float, y: float, text: str, ha: str = "center", va: str = "center") -> None:
    ax.text(
        x,
        y,
        text,
        ha=ha,
        va=va,
        fontsize=FONT_CARD,
        family="serif",
        zorder=20,
        clip_on=False,
        bbox=dict(boxstyle="square,pad=0.2", facecolor="white", edgecolor="white", linewidth=0),
    )


def _link_v(
    ax,
    x: float,
    y_top: float,
    y_bot: float,
    *,
    card: str | None = None,
    card_lo: str | None = None,
    card_hi: str | None = None,
    side: str = "right",
    dashed: bool = False,
) -> None:
    _seg(ax, [(x, y_top), (x, y_bot)], dashed=dashed)
    dx = OFF if side == "right" else -OFF
    ha = "left" if side == "right" else "right"
    mid = (y_top + y_bot) / 2
    if card:
        _card(ax, x + dx, mid, card, ha=ha)
    if card_lo:
        _card(ax, x + dx, y_top - OFF, card_lo, ha=ha, va="top")
    if card_hi:
        _card(ax, x + dx, y_bot + OFF, card_hi, ha=ha, va="bottom")


def _link_h(
    ax,
    x_left: float,
    x_right: float,
    y: float,
    *,
    card: str | None = None,
    card_left: str | None = None,
    card_right: str | None = None,
    dashed: bool = False,
) -> None:
    _seg(ax, [(x_left, y), (x_right, y)], dashed=dashed)
    if card:
        _card(ax, (x_left + x_right) / 2, y + OFF, card)
    if card_left:
        _card(ax, x_left + OFF, y + OFF, card_left, ha="left")
    if card_right:
        _card(ax, x_right - OFF, y + OFF, card_right, ha="right")


def _draw_nodes(ax, nodes: dict[str, Node]) -> None:
    for n in nodes.values():
        ax.add_patch(
            mpatches.Rectangle(
                (n.left, n.bottom),
                n.w,
                n.h,
                facecolor="white",
                edgecolor="black",
                linewidth=1.8,
                zorder=10,
            )
        )
        ax.text(
            n.cx,
            n.cy,
            n.name,
            ha="center",
            va="center",
            fontsize=FONT_ENTITY,
            family="serif",
            zorder=14,
        )


def draw_figure(path: Path, dpi: int = 200) -> None:
    fig, ax = plt.subplots(figsize=(W / 100, H / 100), dpi=dpi)
    ax.set_xlim(0, W)
    ax.set_ylim(0, H)
    ax.axis("off")
    ax.set_facecolor("white")
    fig.patch.set_facecolor("white")

    specs = {
        "user": ("User", 175, 1120),
        "tenant": ("Tenant", 175, 960),
        "screen": ("Screen", 500, 1120),
        "playlist": ("Playlist", 820, 1120),
        "playlist_item": ("PlaylistItem", 1140, 1120),
        "schedule": ("Schedule", 920, 940),
        "traffic": ("TrafficLog", 920, 760),
        "screen_booking": ("ScreenBooking", 500, 640),
        "video": ("Video", 500, 460),
        "zone": ("Zone", 175, 170),
        "zone_booking": ("ZoneBooking", 500, 170),
        "event": ("Event", 820, 170),
    }
    nodes = {k: Node(v[0], v[1], v[2], _box_width(v[0])) for k, v in specs.items()}

    u, t = nodes["user"], nodes["tenant"]
    s, sb, v = nodes["screen"], nodes["screen_booking"], nodes["video"]
    pl, pi = nodes["playlist"], nodes["playlist_item"]
    sch, tr = nodes["schedule"], nodes["traffic"]
    z, zb, ev = nodes["zone"], nodes["zone_booking"], nodes["event"]

    _draw_nodes(ax, nodes)

    # User — Tenant (1:1)
    _link_v(ax, u.cx, u.bottom, t.top, card="1 : 1")

    # Screen — ScreenBooking (1:N)
    _link_v(ax, s.cx, s.bottom, sb.top, card_lo="1", card_hi="N", side="left")

    # ScreenBooking — Video (N:1)
    _link_v(ax, sb.cx, sb.bottom, v.top, card="N : 1")

    # Screen — Playlist (1:1)
    _link_h(ax, s.right, pl.left, s.cy, card="1 : 1")

    # Playlist — PlaylistItem (1:N)
    _link_h(ax, pl.right, pi.left, pl.cy, card="1 : N")

    # Screen — Schedule / TrafficLog: ствол по правому краю Screen
    trunk_x = s.right
    _link_v(ax, trunk_x, s.bottom, tr.cy, card_lo="1")
    _link_h(ax, trunk_x, sch.left, sch.cy, card_right="N")
    _link_h(ax, trunk_x, tr.left, tr.cy, card_right="N")

    # Tenant — ScreenBooking (1:N)
    bus_tb_x = 300
    _link_h(ax, t.right, bus_tb_x, t.cy, card_left="1")
    _link_v(ax, bus_tb_x, t.cy, sb.cy, card_hi="N", side="left")
    _link_h(ax, bus_tb_x, sb.left, sb.cy)

    # Tenant — ZoneBooking (1:N)
    bus_tz_y = 300
    _link_v(ax, t.cx, t.bottom, bus_tz_y, card_lo="1", side="left")
    _link_h(ax, t.cx, zb.left, bus_tz_y, card_right="N")
    _link_v(ax, zb.left, bus_tz_y, zb.top)

    # Zone — ZoneBooking (1:N)
    _link_h(ax, z.right, zb.left, z.cy, card="1 : N")

    # ZoneBooking — Event (N:1)
    _link_h(ax, zb.right, ev.left, zb.cy, card="N : 1")

    # ScreenBooking — PlaylistItem (1:N, пунктир)
    arc_y = pi.top + OFF
    bus_form_x = 1260
    _link_h(ax, sb.right, bus_form_x, sb.cy, card_left="1", dashed=True)
    _link_v(ax, bus_form_x, arc_y, sb.cy, dashed=True)
    _link_h(ax, pi.cx, bus_form_x, arc_y, card="1 : N", dashed=True)
    _link_v(ax, pi.cx, arc_y, pi.top, dashed=True)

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
