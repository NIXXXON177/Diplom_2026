<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Screen;
use App\Models\ScreenBooking;
use App\Services\ScreenAirtimeCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlaylistController extends Controller
{
    public function __construct(
        private ScreenAirtimeCalculator $airtime
    ) {}

    public function index()
    {
        $screens = Screen::query()
            ->with([
                'bookings' => fn ($q) => $q->whereIn('status', ScreenAirtimeCalculator::STATUSES_COUNTING)
                    ->with('media')
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            ])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (Screen $screen) {
                $bookings = $screen->bookings;
                $videosCount = $bookings->whereNotNull('media_id')->count();
                $periodSecPerDay = (int) $bookings->sum(fn ($b) => $this->airtime->secondsPerDayForBooking($b));
                $capacity = $this->airtime->capacitySeconds($screen);

                return (object) [
                    'screen' => $screen,
                    'playlist_name' => "Плейлист {$screen->name}",
                    'videos_count' => $videosCount,
                    'period_sec_per_day' => $periodSecPerDay,
                    'capacity_sec' => $capacity,
                    'over_capacity_day' => $periodSecPerDay > $capacity,
                    'dirty_montage' => ($screen->playlist_version ?? 0) > ($screen->montage_synced_version ?? 0),
                ];
            });

        return view('admin.playlists.index', compact('screens'));
    }

    public function airtimeMatrix(Request $request)
    {
        $days = max(1, min(31, (int) $request->query('days', 14)));
        $start = $request->filled('from')
            ? Carbon::parse($request->query('from'))->startOfDay()
            : now()->startOfDay();

        $screens = Screen::where('is_active', true)->orderBy('name')->get();
        $dates = collect(range(0, $days - 1))->map(fn (int $i) => $start->copy()->addDays($i));
        $matrix = $this->airtime->matrixForScreens($screens, $start, $days);

        return view('admin.playlists.airtime-matrix', compact('screens', 'dates', 'matrix', 'days', 'start'));
    }

    public function show(Screen $screen)
    {
        $screen->load([
            'bookings' => fn ($q) => $q->with('media')->orderBy('sort_order')->orderBy('id'),
        ]);

        $playlistRows = $screen->bookings->values()->map(function (ScreenBooking $item, int $idx): object {
            $secPerDay = $this->airtime->secondsPerDayForBooking($item);
            $days = $this->airtime->inclusiveDayCount($item);
            $playsPerDay = max(1, (int) ($item->plays_per_day ?? 1));
            $totalPlays = $playsPerDay * $days;

            return (object) [
                'booking' => $item,
                'position' => $idx + 1,
                'sec_per_day' => $secPerDay,
                'days' => $days,
                'plays_per_day' => $playsPerDay,
                'total_plays' => $totalPlays,
                'total_airtime_sec' => $secPerDay * $days,
            ];
        });

        $periodTotals = [
            'sec_per_day' => (int) $playlistRows->sum(fn ($r) => $r->sec_per_day),
            'clips' => $playlistRows->count(),
        ];

        $capacity = $this->airtime->capacitySeconds($screen);
        $playlistFitsPeakDay = $periodTotals['sec_per_day'] <= $capacity;

        $montageStale = ($screen->playlist_version ?? 0) > ($screen->montage_synced_version ?? 0);

        $todayRemaining = $this->airtime->remainingSecondsOnDate($screen, Carbon::today());

        return view('admin.playlists.show', compact(
            'screen',
            'playlistRows',
            'periodTotals',
            'capacity',
            'playlistFitsPeakDay',
            'montageStale',
            'todayRemaining',
        ));
    }

    public function exportMontage(Screen $screen): StreamedResponse
    {
        $screen->load([
            'bookings' => fn ($q) => $q->with('media')->orderBy('sort_order')->orderBy('id'),
        ]);

        $filename = 'playlist_montaj_'.$screen->id.'_'.now()->format('Y-m-d_H-i').'.csv';

        return Response::streamDownload(function () use ($screen): void {
            echo "\xEF\xBB\xBF";

            $header = implode(';', [
                'Позиция',
                'Название_ролика',
                'Файл_на_диске',
                'Длительность_сек',
                'Показов_в_день',
                'Дата_начала',
                'Дата_окончания',
                'Дней_в_периоде',
                'Всего_показов_в_периоде',
                'Сек_эфира_в_день',
                'Сек_эфира_за_период',
                'Отметка_получено',
            ]);
            echo $header."\r\n";

            foreach ($screen->bookings as $idx => $item) {
                $secPerDay = $this->airtime->secondsPerDayForBooking($item);
                $days = $this->airtime->inclusiveDayCount($item);
                $playsPerDay = max(1, (int) ($item->plays_per_day ?? 1));
                $totalPlays = $playsPerDay * $days;

                $row = [
                    $idx + 1,
                    $item->media?->original_name ?? $item->media?->file_name ?? '',
                    $item->media?->file_name ?? '',
                    (string) ($item->media?->duration_sec ?? 0),
                    (string) $playsPerDay,
                    $item->start_date?->format('d.m.Y') ?? '',
                    $item->end_date?->format('d.m.Y') ?? '',
                    (string) $days,
                    (string) $totalPlays,
                    (string) $secPerDay,
                    (string) ($secPerDay * $days),
                    '',
                ];
                echo implode(';', array_map(fn ($v) => str_replace(["\r", "\n", ';'], [' ', ' ', ','], (string) $v), $row))."\r\n";
            }
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function acknowledgeMontage(Screen $screen)
    {
        $screen->update([
            'montage_synced_version' => $screen->playlist_version ?? 0,
        ]);

        return back()->with('success', 'Плейлист отмечен как синхронизированный с монтажом.');
    }

    public function importNames(Request $request, Screen $screen)
    {
        $validated = $request->validate([
            'lines' => ['required', 'string', 'max:10000'],
        ]);

        $names = collect(preg_split('/\r\n|\r|\n/', $validated['lines']))
            ->map(fn (string $l) => trim($l))
            ->filter()
            ->values();

        $bookings = $screen->bookings()->with('media')->orderBy('sort_order')->orderBy('id')->get();

        $remaining = $bookings->values();
        $order = 0;
        foreach ($names as $line) {
            $needle = mb_strtolower($line);
            /** @var ScreenBooking|null $found */
            $found = $remaining->first(function (ScreenBooking $b) use ($needle) {
                $t = mb_strtolower(trim((string) ($b->media?->original_name ?? $b->media?->file_name ?? '')));

                return $t === $needle;
            });

            if ($found) {
                $found->update(['sort_order' => ++$order]);
                $remaining = $remaining->reject(fn (ScreenBooking $b) => $b->id === $found->id)->values();
            }
        }

        foreach ($remaining as $extra) {
            $extra->update(['sort_order' => ++$order]);
        }

        return back()->with('success', 'Очередь обновлена по списку названий (совпадения сверху вниз).');
    }

    public function printPlaylist(Screen $screen)
    {
        $screen->load([
            'bookings' => fn ($q) => $q->with('media')->orderBy('sort_order')->orderBy('id'),
        ]);

        return view('admin.playlists.print', [
            'screen' => $screen,
            'airtime' => $this->airtime,
        ]);
    }
}
