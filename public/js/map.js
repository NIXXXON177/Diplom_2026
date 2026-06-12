window.mallMapPage = function (zoneData, screenData, patchUrlTemplate) {
    /** Подсказки: подпись на SVG-схеме → секция ТРЦ и залы рекламных экранов. */
    const SECTION_HINTS = [
        { pattern: /вход|тамбур|витрин/i, section: "Вход", zoneNames: ["Входы"] },
        { pattern: /атриум|москва|ювелир|парфюм|обувь|сумк|бельё|детск/i, section: "Москва", zoneNames: ["Москва", "Лифты", "Эскалаторы"] },
        { pattern: /берлин|банкет/i, section: "Берлин", zoneNames: ["Берлин"] },
        { pattern: /париж|фуд|депо|ресторан|кофе|супермаркет/i, section: "Париж", zoneNames: ["Париж"] },
        { pattern: /фасад|дорогомилов|евразии/i, section: "Фасад", zoneNames: ["Фасад"] },
        { pattern: /эскалатор|парковк/i, section: "Москва", zoneNames: ["Эскалаторы", "Москва"] },
        { pattern: /кино|боулинг|joki|аттракцион/i, section: "Париж", zoneNames: ["Париж"] },
    ];

    return {
        floors: [0, 1, 2, 3, 4, 5, 6, 7],
        zones: zoneData || [],
        screens: screenData || [],
        activeFloor: 1,
        editMode: false,
        detailPanel: { open: false, type: "", item: {} },
        unplaced: [],
        dragging: null,
        pzInstances: {},
        dragHint: { show: false, x: 0, y: 0, text: "" },
        currentPanzoomFloor: null,

        init() {
            this.unplaced = this.screens.filter((s) => s.map_x === null || s.map_y === null);
            if (typeof Panzoom === "undefined") {
                console.error("Panzoom не загружен. Проверьте файл public/vendor/panzoom.min.js и npm run vendor:panzoom.");
            } else {
                this.initPanzoomForFloor(this.activeFloor);
            }
            this.bindGlobalDrag();
            window.addEventListener("toast", (event) => {
                if (window.toastManager) {
                    const type = event.detail?.type || "info";
                    const message = event.detail?.message || "";
                    if (window.toastManager[type]) window.toastManager[type](message);
                }
            });
        },

        screenHallName(screen) {
            return screen?.zone_name || screen?.zone || "";
        },

        sameFloor(screenFloor, floor) {
            const normalized = screenFloor === null || screenFloor === undefined ? 1 : Number(screenFloor);
            return normalized === Number(floor);
        },

        floorCount(floor) {
            return this.screens.filter((s) => this.sameFloor(s.floor, floor)).length;
        },

        floorScreens(floor) {
            return this.screens.filter(
                (s) =>
                    this.sameFloor(s.floor, floor) &&
                    s.map_x !== null &&
                    s.map_y !== null
            );
        },

        unplacedByFloor(floor) {
            return this.unplaced.filter((s) => this.sameFloor(s.floor, floor));
        },

        sectionHintForSvgLabel(label) {
            const text = String(label || "");
            return SECTION_HINTS.find((hint) => hint.pattern.test(text)) || null;
        },

        findCommercialZone(svgLabel) {
            const lower = String(svgLabel || "").toLowerCase().trim();
            if (!lower) {
                return null;
            }

            const exact = this.zones.find((z) => (z.name || "").toLowerCase() === lower);
            if (exact) {
                return exact;
            }

            const partial = this.zones.find((z) => {
                const name = (z.name || "").toLowerCase();
                return name.includes(lower) || lower.includes(name);
            });
            if (partial) {
                return partial;
            }

            const hint = this.sectionHintForSvgLabel(svgLabel);
            if (!hint) {
                return null;
            }

            return (
                this.zones.find((z) => (z.section || "") === hint.section) || {
                    id: null,
                    name: svgLabel,
                    section: hint.section,
                    screen_zone_names: hint.zoneNames,
                    screens_count: this.countScreensByZoneNames(hint.zoneNames),
                }
            );
        },

        countScreensByZoneNames(zoneNames) {
            if (!zoneNames?.length) {
                return 0;
            }
            return this.screens.filter((s) => zoneNames.includes(this.screenHallName(s))).length;
        },

        screensInMapZone(item) {
            if (!item?.bounds) {
                return [];
            }
            const floor = Number(item.floor ?? 0);
            const { x, y, w, h } = item.bounds;

            return this.screens.filter((s) => {
                if (!this.sameFloor(s.floor, floor)) {
                    return false;
                }
                if (s.map_x === null || s.map_y === null) {
                    return false;
                }

                return s.map_x >= x && s.map_x <= x + w && s.map_y >= y && s.map_y <= y + h;
            });
        },

        screensInCatalogSection(item) {
            const names = item?.section_zone_names || [];
            if (!names.length) {
                return [];
            }

            return this.screens.filter((s) => names.includes(this.screenHallName(s)));
        },

        selectZoneByName(zoneName, floor, colorKey, bounds = null) {
            const commercial = this.findCommercialZone(zoneName);
            const hint = this.sectionHintForSvgLabel(zoneName);
            const section =
                commercial?.section ||
                hint?.section ||
                null;
            const sectionZoneNames =
                commercial?.screen_zone_names ||
                hint?.zoneNames ||
                [];
            const sectionScreenCount =
                commercial?.screens_count ??
                this.countScreensByZoneNames(sectionZoneNames);

            this.detailPanel = {
                open: true,
                type: "zone",
                item: {
                    id: commercial?.id ?? null,
                    name: zoneName,
                    color: colorKey,
                    floor: Number(floor),
                    bounds: bounds,
                    section: section,
                    section_zone_names: sectionZoneNames,
                    section_screen_count: sectionScreenCount,
                    commercial_zone_name: commercial?.name ?? null,
                },
            };
        },

        selectScreen(screen) {
            if (this.editMode) return;
            this.detailPanel = { open: true, type: "screen", item: screen };
        },

        closePanel() {
            this.detailPanel.open = false;
        },

        switchFloor(floor) {
            const prevFloor = this.activeFloor;
            this.activeFloor = Number(floor);
            this.detailPanel.open = false;
            this.dragging = null;
            this.dragHint.show = false;
            this.initPanzoomForFloor(this.activeFloor);
            if (this.pzInstances[prevFloor]) {
                this.pzInstances[prevFloor].reset();
            }
        },

        setEditMode(enabled) {
            this.editMode = !!enabled;
            document.body.classList.toggle('map-edit-mode', this.editMode);
            this.dragging = null;
            this.dragHint.show = false;
        },

        initPanzoomForFloor(floor) {
            if (typeof Panzoom === "undefined") {
                return;
            }
            this.$nextTick(() => {
                const container = this.$el.querySelector(`[data-floor-container="${floor}"]`);
                if (!container) return;
                const svg = container.querySelector("svg");
                if (!svg) return;

                if (!this.pzInstances[floor]) {
                    this.pzInstances[floor] = Panzoom(svg, {
                        minScale: 0.5,
                        maxScale: 4,
                        step: 0.3,
                        excludeClass: "screen-marker",
                    });
                }
                this.currentPanzoomFloor = floor;
            });
        },

        zoomIn() {
            const pz = this.pzInstances[this.activeFloor];
            if (pz) pz.zoomIn();
        },

        zoomOut() {
            const pz = this.pzInstances[this.activeFloor];
            if (pz) pz.zoomOut();
        },

        zoomReset() {
            const pz = this.pzInstances[this.activeFloor];
            if (pz) pz.reset();
        },

        panelDragStart(screen, event) {
            event.dataTransfer.setData("screenId", String(screen.id));
            event.dataTransfer.effectAllowed = "move";
        },

        svgDropOver(event) {
            event.dataTransfer.dropEffect = "move";
        },

        async svgDrop(event, floor) {
            const idRaw = event.dataTransfer.getData("screenId");
            if (!idRaw) return;
            const screenId = Number(idRaw);
            const screen = this.screens.find((s) => Number(s.id) === screenId);
            if (!screen) return;

            const svg = event.currentTarget.querySelector("svg");
            if (!svg) return;
            const point = this.clientToSvg(svg, event.clientX, event.clientY);

            screen.map_x = Math.max(0, Math.min(1200, point.x));
            screen.map_y = Math.max(0, Math.min(900, point.y));
            screen.floor = Number(floor);

            const ok = await this.savePosition(screen);
            if (ok) {
                this.unplaced = this.unplaced.filter((s) => Number(s.id) !== screenId);
                this.dispatchToast("success", "Позиция экрана сохранена");
            } else {
                screen.map_x = null;
                screen.map_y = null;
                this.dispatchToast("error", "Не удалось сохранить позицию");
            }
        },

        bindGlobalDrag() {
            document.addEventListener("mousemove", (event) => {
                if (!this.editMode || !this.dragging) return;
                const container = this.$el.querySelector(`[data-floor-container="${this.activeFloor}"]`);
                const svg = container?.querySelector("svg");
                if (!svg) return;
                const screen = this.screens.find((s) => Number(s.id) === Number(this.dragging.id));
                if (!screen) return;

                const point = this.clientToSvg(svg, event.clientX, event.clientY);
                screen.map_x = Math.max(0, Math.min(1200, point.x - this.dragging.offsetX));
                screen.map_y = Math.max(0, Math.min(900, point.y - this.dragging.offsetY));
                this.dragHint = {
                    show: true,
                    x: event.clientX,
                    y: event.clientY,
                    text: `x:${Math.round(screen.map_x)} y:${Math.round(screen.map_y)}`,
                };
            });

            document.addEventListener("mousedown", (event) => {
                if (!this.editMode) return;
                const marker = event.target.closest(".screen-marker");
                if (!marker) return;
                const screenId = Number(marker.dataset.id);
                const screen = this.screens.find((s) => Number(s.id) === screenId);
                if (!screen) return;
                const svg = marker.closest("svg");
                if (!svg) return;

                const point = this.clientToSvg(svg, event.clientX, event.clientY);
                this.dragging = {
                    id: screenId,
                    startX: screen.map_x,
                    startY: screen.map_y,
                    offsetX: point.x - Number(screen.map_x || 0),
                    offsetY: point.y - Number(screen.map_y || 0),
                    svg,
                };

                const pz = this.pzInstances[this.activeFloor];
                if (pz) pz.setOptions({ disablePan: true });
            });

            document.addEventListener("mouseup", async (event) => {
                if (!this.editMode || !this.dragging) return;
                const screen = this.screens.find((s) => Number(s.id) === Number(this.dragging.id));
                if (!screen) {
                    this.dragging = null;
                    return;
                }

                const svgRect = this.dragging.svg.getBoundingClientRect();
                const droppedInside =
                    event.clientX >= svgRect.left &&
                    event.clientX <= svgRect.right &&
                    event.clientY >= svgRect.top &&
                    event.clientY <= svgRect.bottom;

                if (!droppedInside) {
                    screen.map_x = this.dragging.startX;
                    screen.map_y = this.dragging.startY;
                    this.dispatchToast("error", "Не удалось сохранить позицию");
                } else {
                    const ok = await this.savePosition(screen);
                    if (ok) {
                        this.dispatchToast("success", "Позиция экрана сохранена");
                    } else {
                        screen.map_x = this.dragging.startX;
                        screen.map_y = this.dragging.startY;
                        this.dispatchToast("error", "Не удалось сохранить позицию");
                    }
                }

                const pz = this.pzInstances[this.activeFloor];
                if (pz) pz.setOptions({ disablePan: false });

                this.dragging = null;
                this.dragHint.show = false;
            });
        },

        clientToSvg(svg, clientX, clientY) {
            const point = svg.createSVGPoint();
            point.x = clientX;
            point.y = clientY;
            const ctm = svg.getScreenCTM();
            if (!ctm) return { x: 0, y: 0 };
            return point.matrixTransform(ctm.inverse());
        },

        async savePosition(screen) {
            const url = patchUrlTemplate.replace("__ID__", String(screen.id));
            try {
                const response = await fetch(url, {
                    method: "PATCH",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || "",
                    },
                    body: JSON.stringify({
                        map_x: Number((screen.map_x ?? 0).toFixed(2)),
                        map_y: Number((screen.map_y ?? 0).toFixed(2)),
                        floor: Number(screen.floor ?? this.activeFloor),
                    }),
                });
                const result = await response.json().catch(() => ({}));
                return response.ok && !!result.ok;
            } catch (error) {
                return false;
            }
        },

        dispatchToast(type, message) {
            window.dispatchEvent(new CustomEvent("toast", { detail: { type, message } }));
            if (window.toastManager && typeof window.toastManager[type] === "function") {
                window.toastManager[type](message);
            }
        },
    };
};
