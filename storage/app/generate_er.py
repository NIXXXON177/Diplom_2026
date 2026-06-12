"""ER-диаграмма БД (ч/б, крупный текст, явные связи FK → PK)."""

from __future__ import annotations

import shutil
import zipfile
from dataclasses import dataclass
from pathlib import Path

import matplotlib.pyplot as plt
import matplotlib.patches as mpatches
from matplotlib.patches import Circle

ROOT = Path(r"C:\Users\KILLERFICHA_\Desktop\Dimplom")
OUT = ROOT / "screenshots" / "er_diagram.png"
DOCX = max(
    (p for p in ROOT.glob("*.docx") if "pre_" not in p.name and "backup" not in p.name),
    key=lambda p: p.stat().st_mtime,
)
BACKUP = ROOT / "Объяснительная_записка_pre_er.docx"
MEDIA_NAME = "word/media/image17.png"

W, H = 2720, 3520
BOX_W = 600
HDR_H = 32
ROW_H = 23
FONT_HDR = 15
FONT_COL = 12
GAP_Y = 44

TABLE_SPECS: list[tuple[int, str, list[str]]] = [
    (0, "roles", ["id  PK", "name", "description"]),
    (
        0,
        "users",
        [
            "id  PK",
            "role_id  FK",
            "name",
            "email",
            "password",
            "phone",
            "is_active",
            "personal_data_consented_at",
        ],
    ),
    (
        0,
        "tenants",
        [
            "id  PK",
            "user_id  FK",
            "company_name",
            "contact_person",
            "phone",
            "email",
            "inn",
            "is_active",
        ],
    ),
    (
        0,
        "payments",
        ["id  PK", "tenant_id  FK", "payable_type", "payable_id", "amount", "status", "paid_at"],
    ),
    (1, "event_statuses", ["id  PK", "name"]),
    (
        1,
        "events",
        [
            "id  PK",
            "status_id  FK",
            "organizer_id  FK",
            "title",
            "start_date",
            "end_date",
            "location",
            "budget",
        ],
    ),
    (
        1,
        "commercial_zones",
        ["id  PK", "name", "floor", "section", "area_sqm", "price_per_day", "is_active"],
    ),
    (
        1,
        "zone_bookings",
        [
            "id  PK",
            "zone_id  FK",
            "tenant_id  FK",
            "event_id  FK",
            "start_date",
            "end_date",
            "total_price",
            "status",
        ],
    ),
    (2, "media_statuses", ["id  PK", "name"]),
    (
        2,
        "videos",
        [
            "id  PK",
            "tenant_id  FK",
            "status_id  FK",
            "reviewed_by  FK",
            "file_name",
            "duration_sec",
            "width_px",
            "height_px",
            "recommended_zone",
            "approved_at",
        ],
    ),
    (
        2,
        "screens",
        [
            "id  PK",
            "name",
            "floor",
            "zone_name",
            "width_px",
            "height_px",
            "daily_ad_capacity_sec",
            "playlist_version",
            "map_x",
            "map_y",
        ],
    ),
    (
        3,
        "screen_bookings",
        [
            "id  PK",
            "screen_id  FK",
            "media_id  FK",
            "tenant_id  FK",
            "start_date",
            "end_date",
            "plays_per_day",
            "status",
            "sort_order",
        ],
    ),
    (3, "playlists", ["id  PK", "screen_id  FK", "title"]),
    (
        3,
        "playlist_items",
        ["id  PK", "playlist_id  FK", "video_id  FK", "screen_booking_id  FK", "sort_order"],
    ),
    (
        3,
        "schedules",
        [
            "id  PK",
            "screen_id  FK",
            "playlist_id  FK",
            "days_of_week",
            "time_start",
            "time_end",
            "is_active",
        ],
    ),
    (
        3,
        "traffic_logs",
        [
            "id  PK",
            "screen_id  FK",
            "commercial_zone_id  FK",
            "video_id  FK",
            "playlist_item_id  FK",
            "played_at",
            "duration_sec",
        ],
    ),
]

FK_LINKS: list[tuple[str, str, str]] = [
    ("users", "role_id", "roles"),
    ("tenants", "user_id", "users"),
    ("payments", "tenant_id", "tenants"),
    ("events", "status_id", "event_statuses"),
    ("events", "organizer_id", "users"),
    ("zone_bookings", "zone_id", "commercial_zones"),
    ("zone_bookings", "tenant_id", "tenants"),
    ("zone_bookings", "event_id", "events"),
    ("videos", "tenant_id", "tenants"),
    ("videos", "status_id", "media_statuses"),
    ("videos", "reviewed_by", "users"),
    ("screen_bookings", "screen_id", "screens"),
    ("screen_bookings", "media_id", "videos"),
    ("screen_bookings", "tenant_id", "tenants"),
    ("playlists", "screen_id", "screens"),
    ("playlist_items", "playlist_id", "playlists"),
    ("playlist_items", "video_id", "videos"),
    ("playlist_items", "screen_booking_id", "screen_bookings"),
    ("schedules", "screen_id", "screens"),
    ("schedules", "playlist_id", "playlists"),
    ("traffic_logs", "screen_id", "screens"),
    ("traffic_logs", "commercial_zone_id", "commercial_zones"),
    ("traffic_logs", "video_id", "videos"),
    ("traffic_logs", "playlist_item_id", "playlist_items"),
]

COL_X = [50, 710, 1370, 2030]


def _col_index(t: Table) -> int:
    return min(range(4), key=lambda i: abs(t.x - COL_X[i]))


def _channel_between(a: Table, b: Table, offset: float = 0) -> float:
    ca, cb = _col_index(a), _col_index(b)
    if ca == cb:
        return (a.cx + b.cx) / 2 + offset
    left, right = (a, b) if ca < cb else (b, a)
    return (left.right + right.x) / 2 + offset


class _ChannelAllocator:
    def __init__(self) -> None:
        self._n: dict[tuple[int, int], int] = {}

    def next(self, a: Table, b: Table) -> float:
        ca, cb = sorted((_col_index(a), _col_index(b)))
        idx = self._n.get((ca, cb), 0)
        self._n[(ca, cb)] = idx + 1
        base = _channel_between(a, b)
        return base + (idx - 1) * 16


@dataclass
class Table:
    name: str
    cols: list[str]
    x: float
    y: float
    w: float
    h: float

    @property
    def cx(self) -> float:
        return self.x + self.w / 2

    @property
    def cy(self) -> float:
        return self.y + self.h / 2

    @property
    def top(self) -> float:
        return self.y + self.h

    @property
    def bottom(self) -> float:
        return self.y

    @property
    def right(self) -> float:
        return self.x + self.w

    def fk_y(self, fk: str) -> float:
        for i, col in enumerate(self.cols):
            c = col.lower()
            if fk.lower() in c and "fk" in c:
                return self.top - HDR_H - (i + 0.5) * ROW_H
        return self.cy

    def pk_y(self) -> float:
        return self.top - HDR_H - 0.5 * ROW_H


def _layout() -> dict[str, Table]:
    col_tops = [H - 80.0] * 4
    tables: dict[str, Table] = {}
    for col, name, cols in TABLE_SPECS:
        h = HDR_H + len(cols) * ROW_H + 10
        top = col_tops[col]
        bottom = top - h
        tables[name] = Table(name, cols, COL_X[col], bottom, BOX_W, h)
        col_tops[col] = bottom - GAP_Y
    return tables


def _draw_table(ax, t: Table) -> None:
    ax.add_patch(
        mpatches.Rectangle(
            (t.x, t.y),
            t.w,
            t.h,
            facecolor="white",
            edgecolor="black",
            linewidth=1.8,
            zorder=4,
        )
    )
    ax.add_patch(
        mpatches.Rectangle(
            (t.x, t.top - HDR_H),
            t.w,
            HDR_H,
            facecolor="white",
            edgecolor="black",
            linewidth=1.8,
            zorder=5,
        )
    )
    ax.text(
        t.x + t.w / 2,
        t.top - HDR_H / 2,
        t.name,
        ha="center",
        va="center",
        fontsize=FONT_HDR,
        fontweight="bold",
        family="serif",
        zorder=6,
    )
    for i, col in enumerate(t.cols):
        y = t.top - HDR_H - (i + 0.5) * ROW_H
        bold = "PK" in col or "FK" in col
        ax.text(
            t.x + 12,
            y,
            col,
            ha="left",
            va="center",
            fontsize=FONT_COL,
            fontweight="bold" if bold else "normal",
            family="serif",
            zorder=6,
        )


def _route(parent: Table, child: Table, fk: str, alloc: _ChannelAllocator) -> tuple[list[tuple[float, float]], tuple[float, float]]:
    py = parent.pk_y()
    cy = child.fk_y(fk)

    if parent.right <= child.x:
        ch = alloc.next(parent, child)
        pts = [(parent.right, py), (ch, py), (ch, cy), (child.x, cy)]
        return pts, (child.x, cy)
    if child.right <= parent.x:
        ch = alloc.next(parent, child)
        pts = [(parent.x, py), (ch, py), (ch, cy), (child.right, cy)]
        return pts, (child.right, cy)

    mid_x = parent.cx
    pts = [(mid_x, parent.bottom), (mid_x, cy), (child.cx, cy), (child.cx, child.top)]
    return pts, (child.cx, child.top)


def _draw_routes(ax, tables: dict[str, Table], alloc: _ChannelAllocator) -> list[tuple[float, float]]:
    dots: list[tuple[float, float]] = []
    for child_name, fk, parent_name in FK_LINKS:
        pts, dot = _route(tables[parent_name], tables[child_name], fk, alloc)
        for i in range(len(pts) - 1):
            ax.plot(
                [pts[i][0], pts[i + 1][0]],
                [pts[i][1], pts[i + 1][1]],
                color="black",
                linewidth=1.2,
                zorder=1,
            )
        dots.append(dot)
    return dots


def draw_figure(path: Path, dpi: int = 200) -> None:
    fig, ax = plt.subplots(figsize=(W / 100, H / 100), dpi=dpi)
    ax.set_xlim(0, W)
    ax.set_ylim(0, H)
    ax.axis("off")
    ax.set_facecolor("white")
    fig.patch.set_facecolor("white")

    tables = _layout()
    alloc = _ChannelAllocator()
    dots = _draw_routes(ax, tables, alloc)
    for t in tables.values():
        _draw_table(ax, t)
    for dot_x, dot_y in dots:
        ax.add_patch(Circle((dot_x, dot_y), 5, facecolor="black", edgecolor="black", zorder=8))

    ax.text(
        50,
        36,
        "Связи: линия от PK родителя к строке FK потомка; ● — сторона «многие»; жирный — ключевые поля",
        ha="left",
        va="center",
        fontsize=12,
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
    shutil.copy2(OUT, ROOT / "screenshots" / "er_diagram_clean.png")
    print(f"PNG: {OUT}")
    replace_in_docx(OUT)
    print("DOCX updated (рисунок А.1)")


if __name__ == "__main__":
    main()
