<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('electoral_records', function (Blueprint $table) {
            for ($i = 1; $i <= 10; $i++) {
                $column = "first_round_candidate{$i}_votes";
                if (!Schema::hasColumn('electoral_records', $column)) {
                    $table->unsignedInteger($column)->default(0);
                }
            }

            foreach (['valid', 'blank', 'null'] as $type) {
                $column = "first_round_{$type}_votes";
                if (!Schema::hasColumn('electoral_records', $column)) {
                    $table->unsignedInteger($column)->default(0);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('electoral_records', function (Blueprint $table) {
            for ($i = 1; $i <= 10; $i++) {
                $column = "first_round_candidate{$i}_votes";
                if (Schema::hasColumn('electoral_records', $column)) {
                    $table->dropColumn($column);
                }
            }

            foreach (['valid', 'blank', 'null'] as $type) {
                $column = "first_round_{$type}_votes";
                if (Schema::hasColumn('electoral_records', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
