<?php

namespace Database\Seeders;

use App\Gis\Dissolver;
use App\Gis\GeometryImporter;
use App\Gis\Gis;
use App\Models\Asset;
use App\Models\Parcel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GisDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Ingest the sample boundary file through the SAME importer the upload uses.
        $importer = new GeometryImporter;
        $features = $importer->import(__DIR__.'/data/sample-parcels.geojson', 'sample-parcels.geojson');

        foreach ($features as $f) {
            if (Parcel::where('ref', $f['ref'])->exists()) {
                continue;
            }
            DB::statement(
                'INSERT INTO parcels (uuid, ref, label, source, geom, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ST_GeomFromGeoJSON(?, 1, ?), NOW(), NOW())',
                [(string) Str::uuid(), $f['ref'], $f['label'], 'seed:sample-parcels.geojson', $f['geojson'], Gis::SRID],
            );
        }

        // Link parcels to assets, then dissolve. Delta deliberately shares parcels
        // with Aurora and Borealis so ST_Overlaps has something to find.
        $links = [
            'Aurora' => ['TEN-001', 'TEN-002'],
            'Borealis' => ['TEN-003', 'TEN-004'],
            'Comet' => ['TEN-005', 'TEN-006'],
            'Delta' => ['TEN-002', 'TEN-003'],
        ];

        $dissolver = new Dissolver;
        foreach ($links as $assetName => $refs) {
            $asset = Asset::where('name', $assetName)->first();
            if (! $asset) {
                continue;
            }
            $ids = Parcel::whereIn('ref', $refs)->pluck('id');
            $asset->parcels()->sync($ids);
            $dissolver->recompute($asset->id);
        }
    }
}
