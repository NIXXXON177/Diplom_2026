<?php

namespace App\Http\Controllers;

use App\Models\Screen;
use App\Models\Zone;

class MapController extends Controller
{
    public function index()
    {
        return view('map.index', $this->mapViewData());
    }

    /** @return array{zones: \Illuminate\Support\Collection, screens: \Illuminate\Support\Collection, positionUrlTemplate: string} */
    public function mapViewData(string $positionRouteName = 'screens.position'): array
    {
        $commercialZones = Zone::query()->orderBy('floor')->orderBy('name')->get();
        Zone::attachScreensInSectionCounts($commercialZones);

        $zones = $commercialZones->map(fn (Zone $zone) => [
            'id' => $zone->id,
            'name' => $zone->name,
            'section' => $zone->section,
            'floor' => is_numeric($zone->floor) ? (int) $zone->floor : null,
            'screens_count' => (int) ($zone->screens_count ?? 0),
            'screen_zone_names' => Zone::screenZoneNamesForSection($zone->section),
        ])->values();

        $screens = Screen::with([
            'officialPlaylist',
            'playlists' => fn ($q) => $q->latest('videos.created_at')->limit(1),
        ])->get()->map(function (Screen $screen) {
            $video = $screen->playlists->first();
            $playlistLabel = $screen->officialPlaylist?->title
                ?? $video?->original_name
                ?? $video?->file_name;

            return [
                'id' => $screen->id,
                'name' => $screen->name ?? '',
                'zone_name' => $screen->zone_name ?? '',
                'zone' => $screen->zone_name ?? '',
                'floor' => $this->normalizeScreenFloor($screen->floor) ?? 1,
                'map_x' => $screen->map_x,
                'map_y' => $screen->map_y,
                'status' => $screen->is_active ? 'active' : 'inactive',
                'playlist' => $playlistLabel ?? '',
                'resolution' => $screen->resolution(),
            ];
        })->values();

        $stubScreenId = Screen::query()->value('id') ?? 0;
        $positionUrl = route($positionRouteName, ['screen' => $stubScreenId]);
        $positionUrlTemplate = str_replace('/'.$stubScreenId.'/', '/__ID__/', $positionUrl);

        return compact('zones', 'screens', 'positionUrlTemplate');
    }

    /** Этаж для вкладок карты: 0–7 или null (например, «Фасад»). */
    private function normalizeScreenFloor(mixed $floor): ?int
    {
        if ($floor === null || $floor === '') {
            return 1;
        }

        if (is_numeric($floor)) {
            $value = (int) $floor;

            return ($value >= 0 && $value <= 7) ? $value : null;
        }

        return null;
    }
}
