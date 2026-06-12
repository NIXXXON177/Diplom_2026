<?php

namespace App\Models;

use App\Services\PlaylistSyncService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/** Слот планирования рекламного трафика: экран, период, частота показов. */
class ScreenBooking extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'screen_id',
        'media_id',
        'tenant_id',
        'start_date',
        'end_date',
        'plays_per_day',
        'total_price',
        'status',
        'notes',
        'rejection_reason',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'plays_per_day' => 'integer',
            'total_price' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (ScreenBooking $booking) {
            if ($booking->screen_id) {
                Screen::whereKey($booking->screen_id)->increment('playlist_version');
            }

            app(PlaylistSyncService::class)->syncFromBooking($booking);
        });

        static::deleted(function (ScreenBooking $booking) {
            if ($booking->screen_id) {
                Screen::whereKey($booking->screen_id)->increment('playlist_version');
            }
        });
    }

    public function screen(): BelongsTo
    {
        return $this->belongsTo(Screen::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'start_date', 'end_date', 'plays_per_day', 'total_price', 'rejection_reason'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn(string $eventName) => "Планирование рекламного трафика (экран) было {$this->getEventDescription($eventName)}");
    }

    private function getEventDescription(string $eventName): string
    {
        return match($eventName) {
            'created' => 'создано',
            'updated' => 'обновлено',
            'deleted' => 'удалено',
            default => $eventName,
        };
    }
}
