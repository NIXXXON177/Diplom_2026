<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/** Бронирование коммерческой зоны ТРЦ арендатором (связь с мероприятием опциональна). */
class ZoneBooking extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'zone_id',
        'tenant_id',
        'event_id',
        'start_date',
        'end_date',
        'total_price',
        'status',
        'notes',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'total_price' => 'decimal:2',
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'start_date', 'end_date', 'total_price', 'rejection_reason'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn(string $eventName) => "Бронирование коммерческой зоны было {$this->getEventDescription($eventName)}");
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
