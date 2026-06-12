<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** Коммерческая зона ТРЦ (промо-площадка, аренда по дням). Таблица: commercial_zones. */
class Zone extends Model
{
    use HasFactory;

    protected $table = 'commercial_zones';

    protected $fillable = [
        'name',
        'floor',
        'section',
        'area_sqm',
        'price_per_day',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'area_sqm' => 'decimal:2',
            'price_per_day' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ZoneBooking::class);
    }

    /**
     * Имена залов рекламных экранов (screens.zone_name) в секции ТРЦ (commercial_zones.section).
     */
    public static function screenZoneNamesForSection(?string $section): array
    {
        if ($section === null || $section === '') {
            return [];
        }

        return match ($section) {
            'Вход' => ['Входы'],
            'Москва' => ['Москва', 'Лифты', 'Эскалаторы'],
            'Берлин' => ['Берлин'],
            'Париж' => ['Париж'],
            'Парковка' => [],
            default => [$section],
        };
    }

    /** Рекламные экраны, отнесённые к секции коммерческой зоны. */
    public function screensInSection(): Builder
    {
        return Screen::query()->whereIn('zone_name', static::screenZoneNamesForSection($this->section));
    }

    public function screensInSectionCount(): int
    {
        return (int) $this->screensInSection()->count();
    }

    /**
     * @param  Collection<int, Zone>|array<int, Zone>  $zones
     */
    public static function attachScreensInSectionCounts(Collection|array $zones): void
    {
        $counts = Screen::query()
            ->selectRaw('zone_name, COUNT(*) as aggregate')
            ->whereNotNull('zone_name')
            ->groupBy('zone_name')
            ->pluck('aggregate', 'zone_name');

        foreach ($zones as $zone) {
            $zone->screens_count = collect(static::screenZoneNamesForSection($zone->section))
                ->sum(fn (string $name) => (int) ($counts[$name] ?? 0));
        }
    }
}
