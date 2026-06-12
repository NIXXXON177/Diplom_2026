<?php

namespace App\Services;

use App\Models\Screen;
use App\Models\ScreenBooking;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;

class ScreenAirtimeCalculator
{
    /** Статусы, которые считаются при планировании загрузки эфира. */
    public const STATUSES_COUNTING = ['pending', 'confirmed'];

    public function secondsPerDayForBooking(ScreenBooking $booking): int
    {
        $booking->loadMissing('media');
        $duration = (int) ($booking->media?->duration_sec ?? 0);
        $plays = max(1, (int) ($booking->plays_per_day ?? 1));

        return $plays * $duration;
    }

    public function inclusiveDayCount(ScreenBooking $booking): int
    {
        $start = $booking->start_date instanceof CarbonInterface
            ? $booking->start_date->copy()->startOfDay()
            : Carbon::parse($booking->start_date)->startOfDay();
        $end = $booking->end_date instanceof CarbonInterface
            ? $booking->end_date->copy()->startOfDay()
            : Carbon::parse($booking->end_date)->startOfDay();

        return max(1, $start->diffInDays($end) + 1);
    }

    public function capacitySeconds(Screen $screen): int
    {
        return max(0, (int) ($screen->daily_ad_capacity_sec ?? 7200));
    }

    public function usedSecondsOnDate(Screen $screen, CarbonInterface $date, ?int $ignoreBookingId = null): int
    {
        $query = ScreenBooking::query()
            ->where('screen_id', $screen->id)
            ->whereIn('status', self::STATUSES_COUNTING)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->with('media');

        if ($ignoreBookingId !== null) {
            $query->where('id', '!=', $ignoreBookingId);
        }

        return (int) $query->get()->sum(fn (ScreenBooking $b) => $this->secondsPerDayForBooking($b));
    }

    public function remainingSecondsOnDate(Screen $screen, CarbonInterface $date, ?int $ignoreBookingId = null): int
    {
        return max(0, $this->capacitySeconds($screen) - $this->usedSecondsOnDate($screen, $date, $ignoreBookingId));
    }

    /**
     * @return list<array{date:string, used:int, capacity:int, remaining:int}>
     */
    public function dayBreakdownForScreen(Screen $screen, CarbonInterface $rangeStart, int $days, ?int $ignoreBookingId = null): array
    {
        $out = [];
        $start = $rangeStart->copy()->startOfDay();
        for ($i = 0; $i < $days; $i++) {
            $d = $start->copy()->addDays($i);
            $cap = $this->capacitySeconds($screen);
            $used = $this->usedSecondsOnDate($screen, $d, $ignoreBookingId);
            $out[] = [
                'date' => $d->format('Y-m-d'),
                'used' => $used,
                'capacity' => $cap,
                'remaining' => max(0, $cap - $used),
            ];
        }

        return $out;
    }

    /**
     * @return list<array{date:string, remaining:int, need:int}>
     */
    public function collectOverbookedDaysForScreen(Screen $screen, CarbonInterface $periodStart, CarbonInterface $periodEnd, int $additionalSecondsPerDay, ?int $ignoreBookingId = null): array
    {
        $violationsAll = [];
        foreach (CarbonPeriod::create($periodStart->copy()->startOfDay(), $periodEnd->copy()->startOfDay()) as $day) {
            $remaining = $this->remainingSecondsOnDate($screen, $day, $ignoreBookingId);
            if ($additionalSecondsPerDay > $remaining) {
                $violationsAll[] = [
                    'date' => $day->format('Y-m-d'),
                    'remaining' => $remaining,
                    'need' => $additionalSecondsPerDay,
                ];
            }
        }

        return $violationsAll;
    }

    /**
     * @param  iterable<Screen>  $screens
     * @return array<int, array<int, array{used:int, capacity:int, remaining:int}>>
     */
    public function matrixForScreens(iterable $screens, CarbonInterface $rangeStart, int $days): array
    {
        $matrix = [];
        foreach ($screens as $screen) {
            $row = [];
            foreach ($this->dayBreakdownForScreen($screen, $rangeStart, $days) as $cell) {
                $row[] = [
                    'used' => $cell['used'],
                    'capacity' => $cell['capacity'],
                    'remaining' => $cell['remaining'],
                ];
            }
            $matrix[$screen->id] = $row;
        }

        return $matrix;
    }
}
