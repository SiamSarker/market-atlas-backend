<?php

namespace App\Http\Controllers;

use App\Gis\GeometryImporter;
use App\Gis\Gis;
use App\Models\Parcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ParcelController extends Controller
{
    /** All parcels, with geometry as GeoJSON for rendering. */
    public function index()
    {
        $rows = DB::table('parcels')
            ->select('uuid', 'ref', 'label', 'source', DB::raw('ST_AsGeoJSON(geom) as geojson'))
            ->orderBy('ref')
            ->get();

        return $rows->map(fn ($r) => [
            'uuid' => $r->uuid,
            'ref' => $r->ref,
            'label' => $r->label,
            'source' => $r->source,
            'geometry' => json_decode($r->geojson, true),
        ]);
    }

    /** Upload boundary file (GeoJSON directly; KML/KMZ/SHP via ogr2ogr) → store parcels. */
    public function upload(Request $request, GeometryImporter $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:51200'], // 50 MB
        ]);

        $file = $request->file('file');
        $features = $importer->import($file->getRealPath(), $file->getClientOriginalName());

        $srid = Gis::SRID;
        $created = [];
        foreach ($features as $f) {
            $uuid = (string) Str::uuid();
            DB::statement(
                'INSERT INTO parcels (uuid, ref, label, source, geom, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ST_GeomFromGeoJSON(?, 1, ?), NOW(), NOW())',
                [$uuid, $f['ref'], $f['label'], $file->getClientOriginalName(), $f['geojson'], $srid],
            );
            $created[] = ['uuid' => $uuid, 'ref' => $f['ref'], 'label' => $f['label']];
        }

        return response()->json([
            'imported' => count($created),
            'parcels' => $created,
        ], 201);
    }
}
