<?php

namespace App\Http\Controllers\Geo;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;

class GeoJsonController
{
    private function featureCollection(array $features): array
    {
        return [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];
    }

    public function provinces(Request $request): JsonResponse
    {
        // Si no es PostgreSQL/PostGIS, devuelve colecciÃƒÂ³n vacÃƒÂ­a (no tenemos polÃƒÂ­gonos en MySQL)
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return response()->json($this->featureCollection([]));
        }

        $departmentId = $request->integer('department_id');
        $rows = DB::select(<<<SQL
            SELECT p.id, p.name, d.name AS department,
                   ST_AsGeoJSON(p.geom)::json AS geometry
            FROM provinces p
            JOIN departments d ON d.id = p.department_id
            WHERE ($1 IS NULL OR p.department_id = $1)
              AND p.geom IS NOT NULL
        SQL, [$departmentId ?: null]);

        $features = array_map(function ($r) {
            return [
                'type' => 'Feature',
                'geometry' => $r->geometry,
                'properties' => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'department' => $r->department,
                ],
            ];
        }, $rows);

        return response()->json($this->featureCollection($features));
    }

    public function municipalities(Request $request): JsonResponse
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return response()->json($this->featureCollection([]));
        }

        $provinceId = $request->integer('province_id');
        $rows = DB::select(<<<SQL
            SELECT m.id, m.name, p.name AS province,
                   ST_AsGeoJSON(m.geom)::json AS geometry
            FROM municipalities m
            JOIN provinces p ON p.id = m.province_id
            WHERE ($1 IS NULL OR m.province_id = $1)
              AND m.geom IS NOT NULL
        SQL, [$provinceId ?: null]);

        $features = array_map(function ($r) {
            return [
                'type' => 'Feature',
                'geometry' => $r->geometry,
                'properties' => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'province' => $r->province,
                ],
            ];
        }, $rows);

        return response()->json($this->featureCollection($features));
    }

    public function precincts(Request $request): JsonResponse
    {
        $driver = DB::connection()->getDriverName();
        $municipalityId = $request->integer('municipality_id');
        $bbox = $request->input('bbox');

        if ($driver === 'pgsql') {
            $params = [];
            $where = [];
            if ($municipalityId) {
                $where[] = 'ep.municipality_id = $' . (count($params) + 1);
                $params[] = $municipalityId;
            }
            if ($bbox) {
                $parts = array_map('floatval', explode(',', (string) $bbox));
                if (count($parts) === 4) {
                    [$minx,$miny,$maxx,$maxy] = $parts;
                    $where[] = 'ep.geom && ST_MakeEnvelope($' . (count($params) + 1) . ', $' . (count($params) + 2) . ', $' . (count($params) + 3) . ', $' . (count($params) + 4) . ', 4326)';
                    array_push($params, $minx, $miny, $maxx, $maxy);
                }
            }
            $whereSql = $where ? ('WHERE ' . implode(' AND ', $where) . ' AND ep.geom IS NOT NULL') : 'WHERE ep.geom IS NOT NULL';
            $sql = <<<SQL
                SELECT ep.id, ep.name, m.name AS municipality,
                       ep.enabled, ep.disabled, ep."table" AS tables,
                       ST_AsGeoJSON(ep.geom)::json AS geometry
                FROM electoral_precincts ep
                JOIN municipalities m ON m.id = ep.municipality_id
                $whereSql
            SQL;
            $rows = DB::select($sql, $params);
            $features = array_map(function ($r) {
                return [
                    'type' => 'Feature',
                    'geometry' => $r->geometry,
                    'properties' => [
                        'id' => $r->id,
                        'name' => $r->name,
                        'municipality' => $r->municipality,
                        'enabled' => (int)($r->enabled ?? 0),
                        'disabled' => (int)($r->disabled ?? 0),
                        'tables' => (int)($r->tables ?? 0),
                    ],
                ];
            }, $rows);
            return response()->json($this->featureCollection($features));
        }

        // MySQL: usar columnas latitude/longitude
        $rows = DB::table('electoral_precincts as ep')
            ->join('municipalities as m', 'm.id', '=', 'ep.municipality_id')
            ->when($municipalityId, fn($q) => $q->where('ep.municipality_id', $municipalityId))
            ->whereNotNull('ep.latitude')
            ->whereNotNull('ep.longitude')
            ->select([
                'ep.id','ep.name', 'm.name as municipality', 'ep.latitude', 'ep.longitude',
                DB::raw('ep.`enabled` as enabled'),
                DB::raw('ep.`disabled` as disabled'),
                DB::raw('ep.`table` as tables'),
            ])
            ->get();

        $features = $rows->map(function ($r) {
            return [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [ (float)$r->longitude, (float)$r->latitude ],
                ],
                'properties' => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'municipality' => $r->municipality,
                    'enabled' => (int)($r->enabled ?? 0),
                    'disabled' => (int)($r->disabled ?? 0),
                    'tables' => (int)($r->tables ?? 0),
                ],
            ];
        })->all();

        return response()->json($this->featureCollection($features));
    }

    // guardPgsql ya no se usa; mantenemos compatibilidad dual
}
