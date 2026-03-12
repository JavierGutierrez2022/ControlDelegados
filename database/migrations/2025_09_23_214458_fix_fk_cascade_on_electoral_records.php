<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('electoral_records', function (Blueprint $table) {
            // si el FK se llama distinto, usa el nombre real
            $table->dropForeign(['table_id']); 
            $table->foreign('table_id')
                ->references('id')->on('tables')
                ->onDelete('cascade'); // <— clave!
        });
    }

    public function down(): void
    {
        Schema::table('electoral_records', function (Blueprint $table) {
            $table->dropForeign(['table_id']);
            $table->foreign('table_id')
                ->references('id')->on('tables')
                ->onDelete('restrict'); // o 'no action'
        });
    }
};
