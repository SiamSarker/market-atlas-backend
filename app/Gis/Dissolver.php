<?php

namespace App\Gis;

use Illuminate\Support\Facades\DB;

/**
 * Recomputes an asset's extent as the union (dissolve) of its linked parcels,
 * precomputed and stored on save — exactly the original "merge tenement polygons
 * on save to improve performance" behaviour.
 *
 * MariaDB/MySQL ST_Union is a BINARY function (no aggregate form), so N polygons
 * are folded with a nested ST_Union expression built from the linked parcel ids.
 */
class Dissolver
{
    public function recompute(int $assetId): void
    {
        $ids = DB::table('asset_parcel')
            ->where('asset_id', $assetId)
            ->pluck('parcel_id')
            ->all();

        if ($ids === []) {
            DB::update('UPDATE assets SET geom = NULL WHERE id = ?', [$assetId]);
            return;
        }

        // Fold: ST_Union( ST_Union( p1, p2 ), p3 ) ...
        $expr = '(SELECT geom FROM parcels WHERE id = ?)';
        $bindings = [$ids[0]];
        foreach (array_slice($ids, 1) as $id) {
            $expr = "ST_Union({$expr}, (SELECT geom FROM parcels WHERE id = ?))";
            $bindings[] = $id;
        }

        DB::update("UPDATE assets SET geom = {$expr} WHERE id = ?", [...$bindings, $assetId]);
    }
}
