<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Расписание показа плейлиста по дням недели и времени (таблица schedules в БД). */
class ScheduleSlot extends Model
{
    protected $table = 'schedules';

    protected $fillable = [
        'screen_id',
        'playlist_id',
        'days_of_week',
        'time_start',
        'time_end',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'days_of_week' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function screen(): BelongsTo
    {
        return $this->belongsTo(Screen::class);
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }
}
