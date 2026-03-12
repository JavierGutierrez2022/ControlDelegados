<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('municipalities', function (Blueprint $table) {
            if (!Schema::hasColumn('municipalities', 'mayor_candidates_count')) {
                $table->unsignedTinyInteger('mayor_candidates_count')->default(6);
            }

            if (!Schema::hasColumn('municipalities', 'mayor_candidates_config')) {
                $table->json('mayor_candidates_config')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('municipalities', function (Blueprint $table) {
            if (Schema::hasColumn('municipalities', 'mayor_candidates_config')) {
                $table->dropColumn('mayor_candidates_config');
            }
            if (Schema::hasColumn('municipalities', 'mayor_candidates_count')) {
                $table->dropColumn('mayor_candidates_count');
            }
        });
    }
};
