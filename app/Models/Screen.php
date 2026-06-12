<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Цифровой рекламный носитель ТРЦ (экран для АПРТ). */
class Screen extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'location',
        'floor',
        'zone_name',
        'width_px',
        'height_px',
        'description',
        'has_night_version',
        'is_active',
        'pos_x',
        'pos_y',
        'map_x',
        'map_y',
        'daily_ad_capacity_sec',
        'playlist_version',
        'montage_synced_version',
    ];

    protected function casts(): array
    {
        return [
            'width_px' => 'integer',
            'height_px' => 'integer',
            'floor' => 'integer',
            'has_night_version' => 'boolean',
            'is_active' => 'boolean',
            'map_x' => 'float',
            'map_y' => 'float',
            'daily_ad_capacity_sec' => 'integer',
            'playlist_version' => 'integer',
            'montage_synced_version' => 'integer',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ScreenBooking::class);
    }

    public function playlists(): HasManyThrough
    {
        return $this->hasManyThrough(
            MediaFile::class,
            ScreenBooking::class,
            'screen_id',
            'id',
            'id',
            'media_id'
        );
    }

    public function officialPlaylist(): HasOne
    {
        return $this->hasOne(Playlist::class);
    }

    public function resolution(): string
    {
        if (! $this->width_px || ! $this->height_px) {
            return '—';
        }

        return "{$this->width_px}×{$this->height_px}";
    }
}
