<?php

namespace App\Services;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\ScreenBooking;

class PlaylistSyncService
{
    /** Создаёт или обновляет позицию плейлиста по слоту планирования (screen_bookings). */
    public function syncFromBooking(ScreenBooking $booking): void
    {
        if (! $booking->screen_id) {
            return;
        }

        if (! $booking->media_id) {
            PlaylistItem::query()->where('screen_booking_id', $booking->id)->delete();

            return;
        }

        $playlist = Playlist::query()->firstOrCreate(
            ['screen_id' => $booking->screen_id],
            ['title' => 'Основной плейлист']
        );

        PlaylistItem::query()->updateOrCreate(
            ['screen_booking_id' => $booking->id],
            [
                'playlist_id' => $playlist->id,
                'video_id' => $booking->media_id,
                'sort_order' => (int) ($booking->sort_order ?? 0),
            ]
        );
    }
}
