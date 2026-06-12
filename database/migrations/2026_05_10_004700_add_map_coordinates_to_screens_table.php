<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screens', function (Blueprint $table) {
            if (!Schema::hasColumn('screens', 'map_x')) {
                $table->float('map_x')->nullable()->after('floor');
            }
            if (!Schema::hasColumn('screens', 'map_y')) {
                $table->float('map_y')->nullable()->after('map_x');
            }
        });

        DB::table('screens')->whereNull('floor')->update(['floor' => 1]);
    }

    public function down(): void
    {
        Schema::table('screens', function (Blueprint $table) {
            if (Schema::hasColumn('screens', 'map_x')) {
                $table->dropColumn('map_x');
            }
            if (Schema::hasColumn('screens', 'map_y')) {
                $table->dropColumn('map_y');
            }
        });
    }
};
