<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class ElectoralPrecinctImportController extends Controller
{
    public function template()
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="plantilla_recintos.csv"',
        ];

        $callback = function() {
            $out = fopen('php://output','w');
            fputcsv($out, ['precinct_id','habilitados','deshabilitados','cantidad_mesas']);
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
