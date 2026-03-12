<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return; // Solo para MySQL
        }

        Schema::table('electoral_precincts', function (Blueprint $table) {
            if (!Schema::hasColumn('electoral_precincts', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('address');
            }
            if (!Schema::hasColumn('electoral_precincts', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('electoral_precincts', function (Blueprint $table) {
            if (Schema::hasColumn('electoral_precincts', 'latitude')) {
                $table->dropColumn('latitude');
            }
            if (Schema::hasColumn('electoral_precincts', 'longitude')) {
                $table->dropColumn('longitude');
            }
        });
    }
};

