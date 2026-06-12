<?php

namespace App\Services;

use App\Models\ScheduleSlot;
use App\Models\Screen;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Дополнительная логика планирования расписания по слотам (таблица schedules).
 */
class ScheduleService
{
    /** Активные слоты на указанную дату/время (упрощённая проверка по дню недели). */
    public function activeSlotsForScreenOnDate(Screen $screen, CarbonInterface $moment): Collection
    {
        $w = $moment->isoWeekday();

        return ScheduleSlot::query()
            ->with('playlist')
            ->where('screen_id', $screen->id)
            ->where('is_active', true)
            ->whereJsonContains('days_of_week', $w)
            ->get()
            ->filter(function (ScheduleSlot $slot) use ($moment): bool {
                $t = $moment->format('H:i:s');
                $start = Carbon::parse($slot->time_start)->format('H:i:s');
                $end = Carbon::parse($slot->time_end)->format('H:i:s');

                return $start <= $t && $t <= $end;
            })
            ->values();
    }
}
