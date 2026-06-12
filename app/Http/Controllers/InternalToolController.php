<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\Playlist;
use App\Models\Screen;
use App\Models\ScreenBooking;
use App\Models\ScheduleSlot;
use App\Models\TrafficLog;
use App\Models\Zone;
use App\Services\PlaylistSyncService;
use App\Services\VideoImportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InternalToolController extends Controller
{
    public function dashboard()
    {
        $today = Carbon::today();

        $stats = [];
        $user = auth()->user();
        if ($user && ! $user->isOperator()) {
            $stats = [
                'screens' => Screen::count(),
                'zones' => Zone::count(),
                'videos' => MediaFile::count(),
                'today_shows' => ScreenBooking::whereDate('start_date', '<=', $today)
                    ->whereDate('end_date', '>=', $today)
                    ->count(),
            ];
        }

        $upcomingSchedules = ScreenBooking::with(['screen', 'media'])
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderBy('start_date')
            ->limit(10)
            ->get();

        $latestImports = MediaFile::latest()->limit(5)->get();

        return view('app.dashboard', compact('stats', 'upcomingSchedules', 'latestImports'));
    }

    public function screensIndex()
    {
        $screens = Screen::with(['playlists' => fn ($q) => $q->latest('videos.created_at')->limit(1)])->latest()->get();

        return view('app.screens.index', compact('screens'));
    }

    public function screensShow(Screen $screen)
    {
        $screen->load([
            'officialPlaylist',
            'bookings' => fn ($q) => $q->whereNotNull('media_id')->with('media')->orderBy('sort_order')->limit(5),
        ]);

        return view('app.screens.show', compact('screen'));
    }

    public function zonesIndex()
    {
        $zones = Zone::latest()->get();
        Zone::attachScreensInSectionCounts($zones);

        return view('app.zones.index', compact('zones'));
    }

    public function zonesShow(Zone $zone)
    {
        $zone->screens_count = $zone->screensInSectionCount();
        $screensInSection = $zone->screensInSection()
            ->orderBy('name')
            ->get(['id', 'name', 'zone_name', 'floor', 'width_px', 'height_px', 'is_active']);

        return view('app.zones.show', compact('zone', 'screensInSection'));
    }

    public function zonesCreate()
    {
        return view('app.zones.form', ['zone' => new Zone(), 'isEdit' => false]);
    }

    public function zonesEdit(Zone $zone)
    {
        return view('app.zones.form', compact('zone') + ['isEdit' => true]);
    }

    public function videosIndex(Request $request)
    {
        $status = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $videos = MediaFile::with(['status', 'screenBookings', 'tenant'])
            ->when($status, function ($query) use ($status) {
                if ($status === 'in_playlist') {
                    $query->whereHas('screenBookings');
                } elseif ($status === 'imported') {
                    $query->whereDoesntHave('screenBookings');
                } elseif ($status === 'archived') {
                    $query->whereHas('status', fn ($q) => $q->where('name', 'Отклонено'));
                }
            })
            ->when($search, fn ($query) => $query->where('original_name', 'like', "%{$search}%"))
            ->latest()
            ->get();

        return view('app.videos.index', compact('videos', 'status', 'search'));
    }

    public function videosShow(MediaFile $mediaFile)
    {
        $mediaFile->load(['status', 'tenant', 'screenBookings.screen']);

        $fileExists = $mediaFile->file_path
            && Storage::disk('public')->exists($mediaFile->file_path);

        return view('app.videos.show', [
            'video' => $mediaFile,
            'fileExists' => $fileExists,
            'streamMime' => $this->videoStreamMimeType($mediaFile),
        ]);
    }

    public function videosStream(MediaFile $mediaFile): BinaryFileResponse
    {
        if (! $mediaFile->file_path || ! Storage::disk('public')->exists($mediaFile->file_path)) {
            abort(404, 'Видеофайл не найден.');
        }

        $path = Storage::disk('public')->path($mediaFile->file_path);

        return response()->file($path, [
            'Content-Type' => $this->videoStreamMimeType($mediaFile),
        ]);
    }

    public function videosImport(VideoImportService $importService)
    {
        $result = $importService->import();

        if ($result['imported'] === 0) {
            return back()->with('error', $result['message'].' Пропущено записей: '.$result['skipped'].'.');
        }

        $msg = "{$result['message']} Импортировано: {$result['imported']}, пропущено: {$result['skipped']}.";

        return back()->with('success', $msg);
    }

    public function playlistsIndex()
    {
        $playlists = Screen::with([
            'bookings' => fn ($q) => $q->whereNotNull('media_id')->orderBy('sort_order')->orderBy('id'),
            'bookings.media',
        ])->get()->map(function (Screen $screen) {
            $bookings = $screen->bookings;

            return (object) [
                'id' => $screen->id,
                'name' => "Плейлист {$screen->name}",
                'screen' => $screen,
                'count' => $bookings->count(),
                'duration' => $bookings->sum(fn ($b) => (int) ($b->media?->duration_sec ?? 0)),
                'updated_at' => $bookings->max('updated_at') ?? $screen->updated_at,
            ];
        });

        return view('app.playlists.index', compact('playlists'));
    }

    public function playlistsEdit(Screen $playlist)
    {
        $items = $playlist->bookings()
            ->whereNotNull('media_id')
            ->with('media')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $usedIds = $items->pluck('media_id')->filter()->all();

        $availableVideos = MediaFile::whereNotIn('id', $usedIds)->latest()->limit(30)->get();

        return view('app.playlists.edit', [
            'playlist' => $playlist,
            'items' => $items,
            'availableVideos' => $availableVideos,
        ]);
    }

    public function playlistsReorder(Request $request, Screen $playlist)
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        DB::transaction(function () use ($validated, $playlist): void {
            foreach ($validated['order'] as $pos => $bookingId) {
                $bookingId = (int) $bookingId;

                DB::table('screen_bookings')
                    ->where('id', $bookingId)
                    ->where('screen_id', $playlist->id)
                    ->update(['sort_order' => $pos + 1]);

                DB::table('playlist_items')
                    ->where('screen_booking_id', $bookingId)
                    ->update(['sort_order' => $pos + 1]);
            }

            DB::table('screens')->whereKey($playlist->id)->increment('playlist_version');
        });

        return response()->json(['ok' => true]);
    }

    public function playlistsAddItem(Screen $playlist, Request $request)
    {
        $request->validate(['media_id' => ['required', 'integer', 'exists:videos,id']]);

        $video = MediaFile::findOrFail($request->integer('media_id'));

        ScreenBooking::query()->create([
            'screen_id' => $playlist->id,
            'media_id' => $video->id,
            'tenant_id' => $video->tenant_id,
            'start_date' => now()->startOfDay()->toDateString(),
            'end_date' => now()->addDays(14)->startOfDay()->toDateString(),
            'plays_per_day' => 1,
            'total_price' => null,
            'status' => 'confirmed',
            'notes' => 'Добавлено оператором через панель «Плейлисты»',
            'sort_order' => (int) ScreenBooking::query()->where('screen_id', $playlist->id)->max('sort_order') + 1,
        ]);

        return back()->with('success', 'Ролик добавлен в очередь плейлиста (слот экранного трафика).');
    }

    public function schedulesIndex(Request $request)
    {
        $screenId = $request->integer('screen');
        $todayWd = Carbon::today()->isoWeekday();

        $allScreens = Screen::orderBy('name')->get();

        $schedules = ScheduleSlot::query()
            ->with(['screen', 'playlist'])
            ->when($screenId, fn ($q) => $q->where('screen_id', $screenId))
            ->orderByDesc('updated_at')
            ->paginate(50)
            ->withQueryString();

        $screensWithSlotsToday = ScheduleSlot::query()
            ->where('is_active', true)
            ->whereJsonContains('days_of_week', $todayWd)
            ->pluck('screen_id')
            ->unique();

        return view('app.schedules.index', compact('schedules', 'allScreens', 'screenId', 'screensWithSlotsToday'));
    }

    public function schedulesCreate()
    {
        return view('app.schedules.form', [
            'allScreens' => Screen::orderBy('name')->get(),
            'allPlaylists' => Playlist::with('screen')->orderBy('title')->get(),
            'schedule' => new ScheduleSlot(),
            'isEdit' => false,
        ]);
    }

    public function schedulesStore(Request $request)
    {
        $validated = $request->validate([
            'screen_id' => ['required', 'integer', Rule::exists('screens', 'id')],
            'playlist_id' => [
                'nullable',
                'integer',
                Rule::exists('playlists', 'id')->where(fn ($q) => $q->where('screen_id', $request->integer('screen_id'))),
            ],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['integer', 'min:1', 'max:7'],
            'time_start' => ['required', 'date_format:H:i'],
            'time_end' => ['required', 'date_format:H:i', 'after:time_start'],
            'is_active' => ['boolean'],
        ]);

        $playlistId = $validated['playlist_id'] ?? null;
        $created = Playlist::query()->firstOrCreate(
            ['screen_id' => $validated['screen_id']],
            ['title' => 'Основной плейлист']
        );
        $resolvedPlaylistId = $playlistId ?? $created->id;

        ScheduleSlot::query()->create([
            'screen_id' => $validated['screen_id'],
            'playlist_id' => $resolvedPlaylistId,
            'days_of_week' => array_values(array_unique(array_map('intval', $validated['days_of_week']))),
            'time_start' => $validated['time_start'],
            'time_end' => $validated['time_end'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('schedules.index')->with('success', 'Слот расписания создан.');
    }

    public function schedulesEdit(ScheduleSlot $scheduleSlot)
    {
        return view('app.schedules.form', [
            'allScreens' => Screen::orderBy('name')->get(),
            'allPlaylists' => Playlist::with('screen')->orderBy('title')->get(),
            'schedule' => $scheduleSlot,
            'isEdit' => true,
        ]);
    }

    public function schedulesUpdate(Request $request, ScheduleSlot $scheduleSlot)
    {
        $validated = $request->validate([
            'screen_id' => ['required', 'integer', Rule::exists('screens', 'id')],
            'playlist_id' => [
                'nullable',
                'integer',
                Rule::exists('playlists', 'id')->where(fn ($q) => $q->where('screen_id', $request->integer('screen_id'))),
            ],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['integer', 'min:1', 'max:7'],
            'time_start' => ['required', 'date_format:H:i'],
            'time_end' => ['required', 'date_format:H:i', 'after:time_start'],
            'is_active' => ['boolean'],
        ]);

        Playlist::query()->firstOrCreate(
            ['screen_id' => $validated['screen_id']],
            ['title' => 'Основной плейлист']
        );

        $resolvedPlaylistId = $validated['playlist_id'] ?? Playlist::query()->where('screen_id', $validated['screen_id'])->value('id');
        abort_if(! $resolvedPlaylistId, 422);

        $scheduleSlot->update([
            'screen_id' => $validated['screen_id'],
            'playlist_id' => (int) $resolvedPlaylistId,
            'days_of_week' => array_values(array_unique(array_map('intval', $validated['days_of_week']))),
            'time_start' => $validated['time_start'],
            'time_end' => $validated['time_end'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('schedules.index')->with('success', 'Слот расписания сохранён.');
    }

    public function schedulesDestroy(ScheduleSlot $scheduleSlot)
    {
        $scheduleSlot->delete();

        return redirect()->route('schedules.index')->with('success', 'Слот удалён.');
    }

    public function logsIndex(Request $request)
    {
        $from = $request->date('from');
        $to = $request->date('to');
        $screenId = $request->integer('screen');
        $zoneId = $request->integer('zone');

        $screens = Screen::orderBy('name')->get();
        $zones = Zone::orderBy('name')->get();

        $logs = TrafficLog::query()
            ->with(['screen', 'commercialZone', 'video'])
            ->when($from, fn ($q) => $q->whereDate('played_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('played_at', '<=', $to))
            ->when($screenId, fn ($q) => $q->where('screen_id', $screenId))
            ->when($zoneId, fn ($q) => $q->where('commercial_zone_id', $zoneId))
            ->latest('played_at')
            ->paginate(50)
            ->withQueryString();

        $videos = MediaFile::query()->latest()->take(180)->get();

        return view('app.logs.index', compact('logs', 'screens', 'zones', 'from', 'to', 'screenId', 'zoneId', 'videos'));
    }

    public function logsStore(Request $request)
    {
        $validated = $request->validate([
            'screen_id' => ['required', Rule::exists('screens', 'id')],
            'commercial_zone_id' => ['nullable', Rule::exists('commercial_zones', 'id')],
            'video_id' => ['required', Rule::exists('videos', 'id')],
            'playlist_item_id' => ['nullable', Rule::exists('playlist_items', 'id')],
            'played_at' => ['required', 'date'],
            'duration_sec' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        TrafficLog::query()->create([
            'screen_id' => $validated['screen_id'],
            'commercial_zone_id' => $validated['commercial_zone_id'] ?? null,
            'video_id' => $validated['video_id'],
            'playlist_item_id' => $validated['playlist_item_id'] ?? null,
            'played_at' => Carbon::parse($validated['played_at']),
            'duration_sec' => $validated['duration_sec'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Запись о показе добавлена в журнал.');
    }

    public function logsExport(Request $request): StreamedResponse
    {
        $from = $request->date('from');
        $to = $request->date('to');
        $screenId = $request->integer('screen');
        $zoneId = $request->integer('zone');

        $logs = TrafficLog::query()
            ->with(['screen', 'commercialZone', 'video'])
            ->when($from, fn ($q) => $q->whereDate('played_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('played_at', '<=', $to))
            ->when($screenId, fn ($q) => $q->where('screen_id', $screenId))
            ->when($zoneId, fn ($q) => $q->where('commercial_zone_id', $zoneId))
            ->latest('played_at')
            ->get();

        return response()->streamDownload(function () use ($logs): void {
            echo "\xEF\xBB\xBF";

            echo implode(';', ['Дата_время', 'Экран', 'Зона', 'Ролик', 'Сек'])."\r\n";

            foreach ($logs as $log) {
                $row = [
                    $log->played_at->format('d.m.Y H:i:s'),
                    $log->screen?->name ?? '',
                    $log->commercialZone?->name ?? ($log->screen?->zone_name ?? ''),
                    $log->video?->original_name ?? $log->video?->file_name ?? '',
                    (string) ($log->duration_sec ?? ''),
                ];
                echo implode(';', array_map(fn ($v) => str_replace(["\r", "\n", ';'], [' ', ' ', ','], (string) $v), $row))."\r\n";
            }
        }, 'traffic_logs_'.now()->format('Y-m-d_H-i').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function videoStreamMimeType(MediaFile $mediaFile): string
    {
        $ext = strtolower(pathinfo((string) $mediaFile->file_path, PATHINFO_EXTENSION));

        return match ($ext) {
            'webm' => 'video/webm',
            'mov' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'mkv' => 'video/x-matroska',
            default => 'video/mp4',
        };
    }
}
