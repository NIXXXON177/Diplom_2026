@php
    $zonePalette = [
        'entrance' => ['fill' => '#FFF8E7', 'stroke' => '#F59E0B'],
        'atrium' => ['fill' => '#EFF6FF', 'stroke' => '#3B82F6'],
        'galleryA' => ['fill' => '#F0FDF4', 'stroke' => '#22C55E'],
        'galleryB' => ['fill' => '#FDF4FF', 'stroke' => '#A855F7'],
        'food' => ['fill' => '#FFF1F2', 'stroke' => '#F43F5E'],
        'restaurant' => ['fill' => '#FFF7ED', 'stroke' => '#F97316'],
        'kids' => ['fill' => '#ECFDF5', 'stroke' => '#10B981'],
        'cinema' => ['fill' => '#EEF2FF', 'stroke' => '#6366F1'],
        'tech' => ['fill' => '#F8FAFC', 'stroke' => '#64748B'],
        'banquet' => ['fill' => '#FDF2F8', 'stroke' => '#EC4899'],
        'service' => ['fill' => '#F1F5F9', 'stroke' => '#94A3B8'],
        'fun' => ['fill' => '#FFF9C4', 'stroke' => '#EAB308'],
    ];

    $floorZones = match((int) $floor) {
        0 => [
            ['name' => 'Входная группа', 'x' => 40, 'y' => 40, 'w' => 820, 'h' => 80, 'palette' => 'entrance'],
            ['name' => 'Галерея А', 'x' => 40, 'y' => 130, 'w' => 220, 'h' => 500, 'palette' => 'galleryA'],
            ['name' => 'Атриум', 'x' => 280, 'y' => 130, 'w' => 440, 'h' => 500, 'palette' => 'atrium'],
            ['name' => 'Галерея Б', 'x' => 740, 'y' => 130, 'w' => 120, 'h' => 500, 'palette' => 'galleryB'],
            ['name' => 'Супермаркет / Продукты', 'x' => 40, 'y' => 640, 'w' => 380, 'h' => 80, 'palette' => 'food'],
            ['name' => 'Товары для дома', 'x' => 440, 'y' => 640, 'w' => 420, 'h' => 80, 'palette' => 'tech'],
            ['name' => 'Бытовые услуги', 'x' => 40, 'y' => 160, 'w' => 120, 'h' => 200, 'palette' => 'service'],
        ],
        1 => [
            ['name' => 'Входная группа', 'x' => 40, 'y' => 40, 'w' => 820, 'h' => 80, 'palette' => 'entrance'],
            ['name' => 'Ювелирные изделия и часы', 'x' => 40, 'y' => 130, 'w' => 220, 'h' => 240, 'palette' => 'galleryA'],
            ['name' => 'Парфюмерия / Красота', 'x' => 40, 'y' => 380, 'w' => 220, 'h' => 250, 'palette' => 'galleryB'],
            ['name' => 'Атриум', 'x' => 280, 'y' => 130, 'w' => 440, 'h' => 500, 'palette' => 'atrium'],
            ['name' => 'Обувь и сумки', 'x' => 740, 'y' => 130, 'w' => 120, 'h' => 300, 'palette' => 'galleryA'],
            ['name' => 'Электроника', 'x' => 740, 'y' => 440, 'w' => 120, 'h' => 190, 'palette' => 'tech'],
            ['name' => 'Кафе / Кофейни', 'x' => 40, 'y' => 640, 'w' => 820, 'h' => 80, 'palette' => 'food'],
            ['name' => 'Банки', 'x' => 40, 'y' => 160, 'w' => 120, 'h' => 200, 'palette' => 'service'],
        ],
        2 => [
            ['name' => 'Входная группа', 'x' => 40, 'y' => 40, 'w' => 820, 'h' => 80, 'palette' => 'entrance'],
            ['name' => 'Женская одежда А', 'x' => 40, 'y' => 130, 'w' => 220, 'h' => 500, 'palette' => 'galleryA'],
            ['name' => 'Атриум', 'x' => 280, 'y' => 130, 'w' => 440, 'h' => 500, 'palette' => 'atrium'],
            ['name' => 'Женская одежда Б', 'x' => 740, 'y' => 130, 'w' => 120, 'h' => 500, 'palette' => 'galleryB'],
            ['name' => 'Бельё и домашняя одежда', 'x' => 40, 'y' => 640, 'w' => 820, 'h' => 80, 'palette' => 'restaurant'],
            ['name' => 'Кафе', 'x' => 40, 'y' => 160, 'w' => 120, 'h' => 200, 'palette' => 'food'],
        ],
        3 => [
            ['name' => 'Входная группа', 'x' => 40, 'y' => 40, 'w' => 820, 'h' => 80, 'palette' => 'entrance'],
            ['name' => 'Мужская одежда А', 'x' => 40, 'y' => 130, 'w' => 220, 'h' => 300, 'palette' => 'galleryA'],
            ['name' => 'Спорт / Активный отдых', 'x' => 40, 'y' => 440, 'w' => 220, 'h' => 190, 'palette' => 'fun'],
            ['name' => 'Атриум', 'x' => 280, 'y' => 130, 'w' => 440, 'h' => 500, 'palette' => 'atrium'],
            ['name' => 'Мужская одежда Б', 'x' => 740, 'y' => 130, 'w' => 120, 'h' => 300, 'palette' => 'galleryB'],
            ['name' => 'М.Видео (Электроника)', 'x' => 740, 'y' => 440, 'w' => 120, 'h' => 190, 'palette' => 'tech'],
            ['name' => 'Ресторанная зона', 'x' => 40, 'y' => 640, 'w' => 600, 'h' => 80, 'palette' => 'restaurant'],
            ['name' => 'Кинотеатр Формула Кино', 'x' => 660, 'y' => 640, 'w' => 200, 'h' => 80, 'palette' => 'cinema'],
            ['name' => 'Рестораны', 'x' => 40, 'y' => 160, 'w' => 120, 'h' => 200, 'palette' => 'restaurant'],
        ],
        4 => [
            ['name' => 'Детская зона А', 'x' => 40, 'y' => 40, 'w' => 820, 'h' => 80, 'palette' => 'kids'],
            ['name' => 'Детская одежда', 'x' => 40, 'y' => 130, 'w' => 220, 'h' => 300, 'palette' => 'kids'],
            ['name' => 'Детские игрушки', 'x' => 40, 'y' => 440, 'w' => 220, 'h' => 190, 'palette' => 'kids'],
            ['name' => 'Атриум', 'x' => 280, 'y' => 130, 'w' => 220, 'h' => 240, 'palette' => 'atrium'],
            ['name' => 'Депо / Фудкорт', 'x' => 280, 'y' => 380, 'w' => 440, 'h' => 250, 'palette' => 'food'],
            ['name' => 'Ресторанный дворик', 'x' => 520, 'y' => 130, 'w' => 200, 'h' => 240, 'palette' => 'restaurant'],
            ['name' => 'Кинотеатр Синема Парк', 'x' => 740, 'y' => 130, 'w' => 120, 'h' => 500, 'palette' => 'cinema'],
            ['name' => 'Детские развлечения', 'x' => 40, 'y' => 640, 'w' => 820, 'h' => 80, 'palette' => 'fun'],
        ],
        5 => [
            ['name' => 'Банкетный зал', 'x' => 200, 'y' => 200, 'w' => 600, 'h' => 350, 'palette' => 'banquet'],
            ['name' => 'Техническая зона', 'x' => 40, 'y' => 40, 'w' => 820, 'h' => 120, 'palette' => 'service'],
            ['name' => 'Техническая зона', 'x' => 40, 'y' => 600, 'w' => 820, 'h' => 120, 'palette' => 'service'],
        ],
        6 => [
            ['name' => 'МФЦ Мои Документы', 'x' => 160, 'y' => 200, 'w' => 400, 'h' => 300, 'palette' => 'service'],
            ['name' => 'Прочие сервисы', 'x' => 600, 'y' => 200, 'w' => 200, 'h' => 300, 'palette' => 'tech'],
            ['name' => 'Техническая зона', 'x' => 40, 'y' => 40, 'w' => 820, 'h' => 120, 'palette' => 'service'],
        ],
        7 => [
            ['name' => 'Зона развлечений JOKI JOYA', 'x' => 100, 'y' => 100, 'w' => 700, 'h' => 500, 'palette' => 'fun'],
            ['name' => 'Боулинг', 'x' => 120, 'y' => 120, 'w' => 300, 'h' => 460, 'palette' => 'restaurant'],
            ['name' => 'Детские аттракционы', 'x' => 460, 'y' => 120, 'w' => 320, 'h' => 460, 'palette' => 'kids'],
        ],
        default => [],
    };
@endphp

<svg data-floor="{{ (int) $floor }}" viewBox="0 0 1200 800" class="h-full w-full">
    <rect x="40" y="40" width="820" height="680" rx="12" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2"></rect>
    <rect x="40" y="160" width="120" height="200" rx="8" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2"></rect>
    <rect x="860" y="200" width="120" height="180" rx="8" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2"></rect>

    <rect x="280" y="40" width="440" height="680" fill="none" stroke="#CBD5E1" stroke-width="1" stroke-dasharray="6 3"></rect>

    @foreach([[270,120],[270,620],[700,120],[700,620]] as [$x, $y])
        <rect x="{{ $x }}" y="{{ $y }}" width="30" height="30" fill="#E2E8F0" stroke="#94A3B8" rx="4"></rect>
        <text x="{{ $x + 15 }}" y="{{ $y + 19 }}" text-anchor="middle" class="fill-[#64748B] text-[9px]">Эск.</text>
    @endforeach

    @foreach($floorZones as $zone)
        @php($palette = $zonePalette[$zone['palette']])
        <g
            class="cursor-pointer transition-all duration-150 hover:[filter:drop-shadow(0_0_0_2px_{{ $palette['stroke'] }})]"
            x-on:click="selectZoneByName('{{ $zone['name'] }}', {{ (int) $floor }}, '{{ $zone['palette'] }}', { x: {{ $zone['x'] }}, y: {{ $zone['y'] }}, w: {{ $zone['w'] }}, h: {{ $zone['h'] }} })"
        >
            <rect
                x="{{ $zone['x'] }}"
                y="{{ $zone['y'] }}"
                width="{{ $zone['w'] }}"
                height="{{ $zone['h'] }}"
                rx="8"
                fill="{{ $palette['fill'] }}"
                stroke="{{ $palette['stroke'] }}"
                stroke-width="1.5"
                fill-opacity="0.85"
            ></rect>
            <text
                x="{{ $zone['x'] + ($zone['w'] / 2) }}"
                y="{{ $zone['y'] + ($zone['h'] / 2) - 5 }}"
                text-anchor="middle"
                style="fill: {{ $palette['stroke'] }};"
                class="text-[13px] font-medium"
            >{{ $zone['name'] }}</text>
            @if($zone['h'] > 80)
                <text
                    x="{{ $zone['x'] + ($zone['w'] / 2) }}"
                    y="{{ $zone['y'] + ($zone['h'] / 2) + 14 }}"
                    text-anchor="middle"
                    class="fill-[#64748B] text-[10px]"
                >Этаж {{ (int) $floor }}</text>
            @endif
        </g>
    @endforeach

    <g>
        <template x-for="screen in floorScreens({{ (int) $floor }})" :key="`screen-${screen.id}-{{ (int) $floor }}`">
            <g
                class="screen-marker"
                :data-id="screen.id"
                :data-floor="{{ (int) $floor }}"
                :transform="`translate(${screen.map_x}, ${screen.map_y})`"
                x-on:click.stop="selectScreen(screen)"
            >
                <rect width="22" height="14" rx="3" :fill="screen.status === 'active' ? '#2C5F8A' : '#9CA3AF'" stroke="white" stroke-width="1.5"></rect>
                <text x="11" y="10" text-anchor="middle" class="fill-white text-[8px]">▶</text>
                <title x-text="screen.name"></title>
            </g>
        </template>
    </g>
</svg>
