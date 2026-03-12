<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('electoral_precincts', function (Blueprint $table) {
            if (!Schema::hasColumn('electoral_precincts','enabled')) $table->unsignedInteger('enabled')->default(0);
            if (!Schema::hasColumn('electoral_precincts','disabled')) $table->unsignedInteger('disabled')->default(0);
            if (!Schema::hasColumn('electoral_precincts','table')) $table->unsignedInteger('table')->default(0);
        });
    }
    public function down(): void {
        Schema::table('electoral_precincts', function (Blueprint $table) {
            // $table->dropColumn(['enabled','disabled','table']); // si deseas revertir
        });
    }
};