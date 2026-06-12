<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Screen;
use App\Models\ScreenBooking;
use App\Services\ScreenAirtimeCalculator;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $calc = app(ScreenAirtimeCalculator::class);

        $weekStart = now()->startOfDay();
        $weekRows = collect(range(0, 6))->map(function (int $i) use ($weekStart, $calc) {
            $day = $weekStart->copy()->addDays($i);

            $bookings = ScreenBooking::query()
                ->with(['screen', 'tenant', 'media'])
                ->where('status', 'confirmed')
                ->whereDate('start_date', '<=', $day)
                ->whereDate('end_date', '>=', $day)
                ->get();

            $clips = $bookings->count();
            $plays = (int) $bookings->sum(fn (ScreenBooking $b) => max(1, (int) ($b->plays_per_day ?? 1)));

            $revenue = round($bookings->sum(function (ScreenBooking $b) use ($calc) {
                $days = max(1, $calc->inclusiveDayCount($b));

                return (float) ($b->total_price ?? 0) / $days;
            }), 2);

            $airtimeSec = (int) $bookings->sum(fn (ScreenBooking $b) => $calc->secondsPerDayForBooking($b));

            return [
                'date' => $day,
                'clips' => $clips,
                'plays' => $plays,
                'revenue' => $revenue,
                'airtime_sec' => $airtimeSec,
            ];
        });

        $montageAttention = Screen::query()
            ->where('is_active', true)
            ->whereColumn('playlist_version', '>', 'montage_synced_version')
            ->orderBy('name')
            ->limit(14)
            ->get();

        $pendingAds = ScreenBooking::query()
            ->where('status', 'pending')
            ->with('screen', 'tenant')
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact(
            'weekRows',
            'montageAttention',
            'pendingAds',
        ));
    }
}
