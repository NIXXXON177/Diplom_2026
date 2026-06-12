<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screens', function (Blueprint $table) {
            $table->unsignedInteger('daily_ad_capacity_sec')->default(7200);
            $table->unsignedInteger('playlist_version')->default(0);
            $table->unsignedInteger('montage_synced_version')->default(0);
        });

        Schema::table('screen_bookings', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('screens', function (Blueprint $table) {
            $table->dropColumn(['daily_ad_capacity_sec', 'playlist_version', 'montage_synced_version']);
        });

        Schema::table('screen_bookings', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
