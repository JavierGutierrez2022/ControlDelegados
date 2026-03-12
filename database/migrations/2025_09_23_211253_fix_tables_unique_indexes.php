<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private function indexExists(string $table, string $index): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }

    public function up(): void
    {
        // Ejecutar solo en MySQL/MariaDB; omitir en SQLite u otros drivers
        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() !== 'mysql') {
            return;
        }
        // 1) Quitar UNIQUE en slug si existe
        if ($this->indexExists('tables', 'tables_slug_unique')) {
            DB::statement('DROP INDEX `tables_slug_unique` ON `tables`');
        }

        // 2) Agregar UNIQUE(compuestos)
        Schema::table('tables', function (Blueprint $table) {
            // si ya existen, no pasa nada; el motor lanzaría error, por eso los comprobamos en down()
            $table->unique(['electoral_precinct_id', 'slug'], 'tables_precinct_slug_unique');
            $table->unique(['electoral_precinct_id', 'table_number'], 'tables_precinct_tablenumber_unique');
        });
    }

    public function down(): void
    {
        // Ejecutar solo en MySQL/MariaDB; omitir en SQLite u otros drivers
        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() !== 'mysql') {
            return;
        }
        // 1) Quitar los UNIQUE(compuestos) si existen
        foreach (['tables_precinct_slug_unique', 'tables_precinct_tablenumber_unique'] as $idx) {
            if ($this->indexExists('tables', $idx)) {
                DB::statement("DROP INDEX `{$idx}` ON `tables`");
            }
        }

        // 2) Volver al UNIQUE(slug)
        Schema::table('tables', function (Blueprint $table) {
            $table->unique('slug', 'tables_slug_unique');
        });
    }
};
