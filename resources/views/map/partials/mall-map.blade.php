@props([
    'zones',
    'screens',
    'positionUrlTemplate',
    'showPageHeader' => true,
    'playlistsUrlTemplate' => '/playlists?screen=__ID__',
    'schedulesUrlTemplate' => '/schedules?screen=__ID__',
    'zonesIndexUrl' => null,
    'zonesShowBase' => null,
])

@php
    $zonesIndexUrl ??= route('zones.index');
    $zonesShowBase ??= url('/zones');
@endphp

<script>
window.__MALL_MAP_BOOT__ = {
    zones: @json($zones),
    screens: @json($screens),
    positionUrlTemplate: @json($positionUrlTemplate),
};
</script>
<div
    x-data="mallMapPage(window.__MALL_MAP_BOOT__.zones, window.__MALL_MAP_BOOT__.screens, window.__MALL_MAP_BOOT__.positionUrlTemplate)"
    x-init="init()"
    class="relative space-y-3"
>
    @if($showPageHeader)
        <x-page-header title="Интерактивная карта ТРЦ">
            <div class="relative" x-data="{ open: false }">
                <button type="button" x-on:click="open = !open" class="rounded-md border border-surface-border bg-surface px-3 py-2 text-sm text-text-primary">
                    <span x-text="editMode ? 'Режим редактирования' : 'Режим просмотра'"></span>
                </button>
                <div x-show="open" x-cloak x-on:click.outside="open = false" class="absolute right-0 z-30 mt-1 w-56 rounded-md border border-surface-border bg-surface p-1 shadow-sm">
                    <button type="button" class="w-full rounded px-3 py-2 text-left text-sm hover:bg-surface-muted" x-on:click="setEditMode(false); open = false">Режим просмотра</button>
                    <button type="button" class="w-full rounded px-3 py-2 text-left text-sm hover:bg-surface-muted" x-on:click="setEditMode(true); open = false">Режим редактирования</button>
                </div>
            </div>
        </x-page-header>
    @else
        <div class="flex items-center justify-end">
            <div class="relative" x-data="{ open: false }">
                <button type="button" x-on:click="open = !open" class="inline-flex items-center gap-2 rounded-md border border-surface-border bg-surface px-3 py-2 text-sm text-text-primary">
                    <span x-text="editMode ? 'Режим редактирования' : 'Режим просмотра'"></span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div x-show="open" x-cloak x-on:click.outside="open = false" class="absolute right-0 z-30 mt-1 w-56 rounded-md border border-surface-border bg-surface p-1 shadow-lg">
                    <button type="button" class="w-full rounded px-3 py-2 text-left text-sm hover:bg-surface-muted" x-on:click="setEditMode(false); open = false">Режим просмотра</button>
                    <button type="button" class="w-full rounded px-3 py-2 text-left text-sm hover:bg-surface-muted" x-on:click="setEditMode(true); open = false">Режим редактирования</button>
                </div>
            </div>
        </div>
    @endif

    <div x-show="editMode" x-cloak class="border-l-4 border-amber-400 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        ⚠ Режим редактирования — перетащите экраны на схеме
    </div>

    <div class="relative flex gap-3">
        <aside
            x-show="editMode"
            x-cloak
            class="fixed left-64 top-16 bottom-0 z-20 w-52 overflow-y-auto border-r border-gray-200 bg-white p-3"
        >
            <h3 class="mb-2 text-xs font-semibold uppercase text-gray-400">Не размещены</h3>
            <div class="space-y-2">
                <template x-for="screen in unplacedByFloor(activeFloor)" :key="`unplaced-${screen.id}`">
                    <div
                        draggable="true"
                        x-on:dragstart="panelDragStart(screen, $event)"
                        class="cursor-grab rounded-md border border-gray-200 bg-white p-2 text-sm shadow-sm"
                    >
                        <p class="font-medium text-text-primary" x-text="screen.name"></p>
                        <span class="mt-1 inline-flex rounded-full bg-surface-muted px-2 py-0.5 text-xs text-gray-500" x-text="screen.zone || 'Без зоны'"></span>
                    </div>
                </template>
            </div>
        </aside>

        <div class="relative flex-1 overflow-hidden rounded-lg border border-gray-200 bg-[#F1F5F9]">
            <div class="border-b border-gray-200 bg-white px-4">
                <div class="flex items-center gap-5">
                    <template x-for="floor in floors" :key="`tab-${floor}`">
                        <button
                            type="button"
                            x-on:click="switchFloor(floor)"
                            class="inline-flex items-center gap-2 py-3 text-sm"
                            :class="activeFloor === floor ? 'border-b-2 border-[#2C5F8A] font-medium text-[#2C5F8A]' : 'text-gray-500 hover:text-gray-700'"
                        >
                            <span x-text="`${floor} этаж`"></span>
                            <span class="rounded-full bg-surface-muted px-2 py-0.5 text-xs text-gray-500" x-text="floorCount(floor)"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div class="relative h-[760px] overflow-hidden">
                <div class="absolute right-3 top-3 z-20 overflow-hidden rounded-lg border border-gray-200 bg-white">
                    <button type="button" class="block h-8 w-8 text-sm hover:bg-gray-50" x-on:click="zoomIn()">+</button>
                    <button type="button" class="block h-8 w-8 border-t border-gray-200 text-sm hover:bg-gray-50" x-on:click="zoomOut()">−</button>
                    <button type="button" class="block h-8 w-8 border-t border-gray-200 text-sm hover:bg-gray-50" x-on:click="zoomReset()">↺</button>
                </div>

                @for($floor = 0; $floor <= 7; $floor++)
                    <div
                        x-show="activeFloor === {{ $floor }}"
                        x-cloak
                        data-floor-container="{{ $floor }}"
                        class="h-full w-full cursor-move p-3"
                        x-on:dragover.prevent="svgDropOver($event)"
                        x-on:drop.prevent="svgDrop($event, {{ $floor }})"
                    >
                        @include('map.partials.floor-svg', ['floor' => $floor])
                    </div>
                @endfor

                <div class="absolute bottom-3 left-3 z-10 rounded-lg border border-gray-200 bg-white p-3 text-xs">
                    <div class="grid grid-cols-2 gap-x-6 gap-y-1">
                        <div class="flex items-center gap-2"><span class="h-2 w-2 bg-[#FFF8E7] ring-1 ring-[#F59E0B]"></span>Входная группа</div>
                        <div class="flex items-center gap-2"><span class="h-2 w-2 rounded-sm bg-[#2C5F8A]"></span>Экран активен</div>
                        <div class="flex items-center gap-2"><span class="h-2 w-2 bg-[#EFF6FF] ring-1 ring-[#3B82F6]"></span>Атриум</div>
                        <div class="flex items-center gap-2"><span class="h-2 w-2 rounded-sm bg-[#9CA3AF]"></span>Экран неактивен</div>
                    </div>
                </div>

                <div class="absolute bottom-3 right-3 z-10 rounded-full border border-gray-200 bg-white px-3 py-1 text-xs text-gray-600">
                    <span x-text="`${activeFloor} этаж`"></span>
                    ·
                    <span x-text="`${floorCount(activeFloor)} экранов`"></span>
                </div>

                <div
                    x-show="dragHint.show"
                    x-cloak
                    class="pointer-events-none absolute z-30 rounded bg-gray-900/90 px-2 py-1 text-[11px] text-white"
                    :style="`left:${dragHint.x + 14}px; top:${dragHint.y + 14}px;`"
                    x-text="dragHint.text"
                ></div>
            </div>
        </div>
    </div>

    <div
        class="fixed right-0 top-16 bottom-0 z-30 w-80 border-l border-gray-200 bg-white shadow-xl transition-transform duration-200"
        :class="detailPanel.open ? 'translate-x-0' : 'translate-x-full'"
    >
        <button type="button" class="absolute right-4 top-4 text-xl text-gray-500 hover:text-gray-700" x-on:click="closePanel()">×</button>

        <div class="px-5 pb-8 pt-12">
            <template x-if="detailPanel.type === 'zone'">
                <div>
                    <h2 class="text-lg font-semibold text-text-primary" x-text="detailPanel.item.name"></h2>
                    <p class="mt-2 text-sm text-gray-600">
                        На схеме (<span x-text="`${detailPanel.item.floor} этаж`"></span>):
                        <span class="font-medium text-text-primary" x-text="screensInMapZone(detailPanel.item).length"></span>
                        экранов
                    </p>
                    <template x-if="detailPanel.item.section">
                        <p class="text-xs text-gray-500">
                            В секции «<span x-text="detailPanel.item.section"></span>» в каталоге:
                            <span class="font-medium text-text-primary" x-text="detailPanel.item.section_screen_count ?? 0"></span>
                            экранов
                            <span x-show="detailPanel.item.commercial_zone_name" class="block mt-1">
                                Коммерческая зона: <span x-text="detailPanel.item.commercial_zone_name"></span>
                            </span>
                        </p>
                    </template>
                    <div class="mt-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">На схеме (этот этаж)</p>
                        <div class="mt-2 space-y-2">
                            <template x-for="scr in screensInMapZone(detailPanel.item)" :key="`map-s-${scr.id}`">
                                <div class="flex items-center justify-between rounded-md border border-gray-200 px-3 py-2 text-sm">
                                    <span class="text-text-primary" x-text="scr.name"></span>
                                    <span class="rounded-full px-2 py-0.5 text-xs" :class="scr.status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'" x-text="scr.status === 'active' ? 'Активен' : 'Неактивен'"></span>
                                </div>
                            </template>
                            <p
                                x-show="screensInMapZone(detailPanel.item).length === 0"
                                class="text-sm italic text-gray-500"
                            >
                                Маркеры не расставлены — включите режим редактирования и перетащите экраны на план.
                            </p>
                        </div>
                    </div>
                    <div class="mt-4" x-show="screensInCatalogSection(detailPanel.item).length">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">В каталоге (зал рекламы)</p>
                        <div class="mt-2 max-h-48 space-y-2 overflow-y-auto">
                            <template x-for="scr in screensInCatalogSection(detailPanel.item)" :key="`cat-s-${scr.id}`">
                                <div class="flex items-center justify-between rounded-md border border-dashed border-gray-200 px-3 py-2 text-sm">
                                    <span class="text-text-primary" x-text="scr.name"></span>
                                    <span class="text-xs text-gray-500" x-text="scr.zone_name || scr.zone || '—'"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                    <a
                        class="mt-4 inline-flex text-sm font-medium text-primary hover:underline"
                        :href="detailPanel.item.id ? '{{ $zonesShowBase }}/' + detailPanel.item.id : '{{ $zonesIndexUrl }}'"
                        x-text="detailPanel.item.id ? 'Перейти к коммерческой зоне →' : 'Каталог коммерческих зон →'"
                    ></a>
                </div>
            </template>

            <template x-if="detailPanel.type === 'screen'">
                <div>
                    <h2 class="text-lg font-semibold text-text-primary" x-text="detailPanel.item.name"></h2>
                    <div class="mt-2 flex items-center gap-2">
                        <span class="rounded-full bg-surface-muted px-2 py-0.5 text-xs text-gray-600" x-text="detailPanel.item.zone || 'Без зоны'"></span>
                        <span class="rounded-full px-2 py-0.5 text-xs" :class="detailPanel.item.status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'" x-text="detailPanel.item.status === 'active' ? 'Активен' : 'Неактивен'"></span>
                    </div>
                    <p class="mt-3 text-sm text-gray-700">Разрешение: <span x-text="detailPanel.item.resolution || '1920×1080'"></span></p>
                    <div class="my-4 border-t border-gray-200"></div>
                    <p class="text-sm text-gray-700">Текущий плейлист:</p>
                    <p class="mt-1 text-sm" :class="detailPanel.item.playlist ? 'text-primary' : 'italic text-gray-500'" x-text="detailPanel.item.playlist || 'Плейлист не назначен'"></p>
                    <p class="mt-3 text-sm text-gray-700" x-show="detailPanel.item.map_x !== null">Координаты на схеме: x=<span x-text="Math.round(detailPanel.item.map_x ?? 0)"></span>, y=<span x-text="Math.round(detailPanel.item.map_y ?? 0)"></span></p>
                    <p class="mt-3 text-sm text-amber-700" x-show="detailPanel.item.map_x === null">Не размещён на схеме</p>
                    <div class="my-4 border-t border-gray-200"></div>
                    <a class="mb-2 inline-flex w-full rounded-md bg-primary px-3 py-2 text-sm text-white hover:bg-primary-hover" :href="'{{ $schedulesUrlTemplate }}'.replace('__ID__', detailPanel.item.id)">Редактировать расписание →</a>
                    <a class="inline-flex w-full rounded-md border border-primary px-3 py-2 text-sm text-primary hover:bg-primary-light" :href="'{{ $playlistsUrlTemplate }}'.replace('__ID__', detailPanel.item.id)">Назначить плейлист →</a>
                </div>
            </template>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/panzoom.min.js') }}"></script>
<script src="{{ asset('js/map.js') }}"></script>
