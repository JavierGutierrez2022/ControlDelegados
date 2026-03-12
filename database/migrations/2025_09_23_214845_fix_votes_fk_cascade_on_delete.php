<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            // Primero borramos la relación FK existente
            $table->dropForeign(['electoral_record_id']);

            // Creamos la nueva con cascade
            $table->foreign('electoral_record_id')
                ->references('id')->on('electoral_records')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->dropForeign(['electoral_record_id']);
            $table->foreign('electoral_record_id')
                ->references('id')->on('electoral_records')
                ->onDelete('restrict'); // o 'no action'
        });
    }
};