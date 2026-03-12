<?php

namespace App\Http\Controllers\Geo;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;

class GeoEditController
{
    public function update(Request $request, int $id): JsonResponse
    {
        $driver = DB::connection()->getDriverName();

        $data = $request->validate([
            'lat' => ['nullable','numeric','between:-90,90'],
            'lng' => ['nullable','numeric','between:-180,180'],
            'geometry' => ['nullable','string'], // GeoJSON Point
        ]);

        if ($driver === 'pgsql') {
            if (empty($data['geometry'])) {
                if (!isset($data['lat'], $data['lng'])) {
                    return response()->json(['message' => 'Se requiere lat/lng o geometry GeoJSON'], 422);
                }
                $geojson = json_encode([
                    'type' => 'Point',
                    'coordinates' => [ (float)$data['lng'], (float)$data['lat'] ],
                ]);
            } else {
                $geojson = $data['geometry'];
            }

            DB::update(
                "UPDATE electoral_precincts SET geom = ST_SetSRID(ST_GeomFromGeoJSON(?), 4326) WHERE id = ?",
                [$geojson, $id]
            );

            return response()->json(['ok' => true]);
        }

        // MySQL: guardar lat/lng
        if (!isset($data['lat'], $data['lng'])) {
            if (!isset($data['lat'], $data['lng'])) {
                return response()->json(['message' => 'Se requiere lat/lng o geometry GeoJSON'], 422);
            }
        }
        DB::table('electoral_precincts')
            ->where('id', $id)
            ->update([
                'latitude' => (float)$data['lat'],
                'longitude' => (float)$data['lng'],
            ]);
        return response()->json(['ok' => true]);
    }
}
