<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Приведение БД к структуре, указанной в отчёте по практике:
 * commercial_zones, videos, playlists, playlist_items, schedules, traffic_logs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('zones', 'commercial_zones');
        Schema::rename('media_files', 'videos');

        Schema::table('videos', function (Blueprint $table) {
            $table->string('recommended_zone')->nullable()->after('fps');
            $table->timestamp('approved_at')->nullable()->after('recommended_zone');
        });

        Schema::create('playlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screen_id')->unique()->constrained('screens')->cascadeOnDelete();
            $table->string('title')->default('Основной плейлист');
            $table->timestamps();
        });

        Schema::create('playlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('playlist_id')->constrained('playlists')->cascadeOnDelete();
            $table->foreignId('video_id')->constrained('videos')->cascadeOnDelete();
            $table->foreignId('screen_booking_id')->unique()->constrained('screen_bookings')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screen_id')->constrained('screens')->cascadeOnDelete();
            $table->foreignId('playlist_id')->constrained('playlists')->cascadeOnDelete();
            $table->json('days_of_week');
            $table->time('time_start');
            $table->time('time_end');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('traffic_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screen_id')->constrained('screens')->cascadeOnDelete();
            $table->foreignId('commercial_zone_id')->nullable()->constrained('commercial_zones')->nullOnDelete();
            $table->foreignId('video_id')->constrained('videos')->cascadeOnDelete();
            $table->foreignId('playlist_item_id')->nullable()->constrained('playlist_items')->nullOnDelete();
            $table->timestamp('played_at');
            $table->unsignedInteger('duration_sec')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $this->seedPlaylistsFromBookings();
    }

    /**
     * Создание записей playlists / playlist_items по текущим бронированиям с медиа.
     */
    private function seedPlaylistsFromBookings(): void
    {
        $rows = DB::table('screen_bookings')
            ->whereNotNull('media_id')
            ->orderBy('screen_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $playlistIds = [];

        foreach ($rows->pluck('screen_id')->unique() as $screenId) {
            $playlistIds[$screenId] = DB::table('playlists')->insertGetId([
                'screen_id' => $screenId,
                'title' => 'Основной плейлист',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($rows as $row) {
            $playlistId = $playlistIds[$row->screen_id] ?? null;
            if (! $playlistId) {
                continue;
            }

            DB::table('playlist_items')->insert([
                'playlist_id' => $playlistId,
                'video_id' => $row->media_id,
                'screen_booking_id' => $row->id,
                'sort_order' => $row->sort_order ?? 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('traffic_logs');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('playlist_items');
        Schema::dropIfExists('playlists');

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['recommended_zone', 'approved_at']);
        });

        Schema::rename('videos', 'media_files');
        Schema::rename('commercial_zones', 'zones');
    }
};
