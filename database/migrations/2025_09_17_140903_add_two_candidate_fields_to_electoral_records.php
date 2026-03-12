<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('electoral_records', function (Blueprint $table) {
            if (!Schema::hasColumn('electoral_records', 'candidate1_votes')) {
                $table->unsignedInteger('candidate1_votes')->default(0);
            }
            if (!Schema::hasColumn('electoral_records', 'candidate2_votes')) {
                $table->unsignedInteger('candidate2_votes')->default(0);
            }
            if (!Schema::hasColumn('electoral_records', 'valid_votes')) {
                $table->unsignedInteger('valid_votes')->default(0); // almacenamos la suma
            }
            if (!Schema::hasColumn('electoral_records', 'blank_votes')) {
                $table->unsignedInteger('blank_votes')->default(0);
            }
            if (!Schema::hasColumn('electoral_records', 'null_votes')) {
                $table->unsignedInteger('null_votes')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('electoral_records', function (Blueprint $table) {
            if (Schema::hasColumn('electoral_records', 'candidate1_votes')) {
                $table->dropColumn('candidate1_votes');
            }
            if (Schema::hasColumn('electoral_records', 'candidate2_votes')) {
                $table->dropColumn('candidate2_votes');
            }
            if (Schema::hasColumn('electoral_records', 'valid_votes')) {
                $table->dropColumn('valid_votes');
            }
            if (Schema::hasColumn('electoral_records', 'blank_votes')) {
                $table->dropColumn('blank_votes');
            }
            if (Schema::hasColumn('electoral_records', 'null_votes')) {
                $table->dropColumn('null_votes');
            }
        });
    }
};
