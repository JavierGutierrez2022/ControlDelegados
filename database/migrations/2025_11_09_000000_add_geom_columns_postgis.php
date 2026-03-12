<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Solo ejecutar en PostgreSQL
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        // Asegurar extensión PostGIS
        DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');

        // Agregar columnas geométricas si no existen
        // departments: multipolygon
        DB::statement("ALTER TABLE departments ADD COLUMN IF NOT EXISTS geom geometry(MultiPolygon,4326)");
        DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_indexes WHERE schemaname = 'public' AND indexname = 'departments_geom_gist') THEN CREATE INDEX departments_geom_gist ON departments USING GIST (geom); END IF; END $$;");

        // provinces: multipolygon
        DB::statement("ALTER TABLE provinces ADD COLUMN IF NOT EXISTS geom geometry(MultiPolygon,4326)");
        DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_indexes WHERE schemaname = 'public' AND indexname = 'provinces_geom_gist') THEN CREATE INDEX provinces_geom_gist ON provinces USING GIST (geom); END IF; END $$;");

        // municipalities: multipolygon
        DB::statement("ALTER TABLE municipalities ADD COLUMN IF NOT EXISTS geom geometry(MultiPolygon,4326)");
        DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_indexes WHERE schemaname = 'public' AND indexname = 'municipalities_geom_gist') THEN CREATE INDEX municipalities_geom_gist ON municipalities USING GIST (geom); END IF; END $$;");

        // electoral_precincts: point (ubicación)
        DB::statement("ALTER TABLE electoral_precincts ADD COLUMN IF NOT EXISTS geom geometry(Point,4326)");
        DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_indexes WHERE schemaname = 'public' AND indexname = 'electoral_precincts_geom_gist') THEN CREATE INDEX electoral_precincts_geom_gist ON electoral_precincts USING GIST (geom); END IF; END $$;");
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        // Quitar índices y columnas geom
        DB::statement("DROP INDEX IF EXISTS electoral_precincts_geom_gist");
        DB::statement("ALTER TABLE electoral_precincts DROP COLUMN IF EXISTS geom");

        DB::statement("DROP INDEX IF EXISTS municipalities_geom_gist");
        DB::statement("ALTER TABLE municipalities DROP COLUMN IF EXISTS geom");

        DB::statement("DROP INDEX IF EXISTS provinces_geom_gist");
        DB::statement("ALTER TABLE provinces DROP COLUMN IF EXISTS geom");

        DB::statement("DROP INDEX IF EXISTS departments_geom_gist");
        DB::statement("ALTER TABLE departments DROP COLUMN IF EXISTS geom");
    }
};

