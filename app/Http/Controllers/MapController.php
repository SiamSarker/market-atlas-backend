<?php

namespace App\Http\Controllers;

use App\Gis\Gis;
use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MapController extends Controller
{
    /**
     * Assets whose dissolved extent intersects the viewport bbox, as a GeoJSON
     * FeatureCollection. bbox = "minLng,minLat,maxLng,maxLat" (optional → all).
     * Uses ST_Intersects against the viewport envelope.
     */
    public function assets(Request $request)
    {
        $query = DB::table('assets as a')
            ->join('companies as c', 'c.id', '=', 'a.company_id')
            ->whereNotNull('a.geom')
            ->select(
                'a.uuid', 'a.name', 'a.category', 'a.stage',
                'c.ticker', 'c.name as company', 'c.price', 'c.market_cap',
                DB::raw('ST_AsGeoJSON(a.geom) as geojson'),
            );

        if ($bbox = $request->query('bbox')) {
            [$minLng, $minLat, $maxLng, $maxLat] = array_map('floatval', explode(',', $bbox));
            $envelope = sprintf(
                'POLYGON((%1$F %2$F, %3$F %2$F, %3$F %4$F, %1$F %4$F, %1$F %2$F))',
                $minLng, $minLat, $maxLng, $maxLat,
            );
            $query->whereRaw('ST_Intersects(a.geom, ST_GeomFromText(?, ?))', [$envelope, Gis::SRID]);
        }

        $features = $query->get()->map(fn ($r) => [
            'type' => 'Feature',
            'geometry' => json_decode($r->geojson, true),
            'properties' => [
                'uuid' => $r->uuid,
                'asset' => $r->name,
                'category' => $r->category,
                'stage' => $r->stage,
                'ticker' => $r->ticker,
                'company' => $r->company,
                'price' => (float) $r->price,
                'market_cap' => (float) $r->market_cap,
            ],
        ]);

        return response()->json(['type' => 'FeatureCollection', 'features' => $features]);
    }

    /**
     * Which asset(s) cover a clicked point? ST_Contains point-in-polygon.
     * Multiple hits = overlapping assets at that location (the "multiple projects" case).
     */
    public function at(Request $request)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
        ]);

        $point = sprintf('POINT(%F %F)', (float) $data['lng'], (float) $data['lat']);

        $rows = DB::table('assets as a')
            ->join('companies as c', 'c.id', '=', 'a.company_id')
            ->whereNotNull('a.geom')
            ->whereRaw('ST_Contains(a.geom, ST_GeomFromText(?, ?))', [$point, Gis::SRID])
            ->select('a.uuid', 'a.name', 'c.ticker', 'c.name as company', 'c.price')
            ->get();

        return response()->json(['count' => $rows->count(), 'assets' => $rows]);
    }

    /** Other assets whose extent geometrically overlaps this one (ST_Overlaps). */
    public function overlaps(Asset $asset)
    {
        $rows = DB::table('assets as a')
            ->join('companies as c', 'c.id', '=', 'a.company_id')
            ->where('a.id', '!=', $asset->id)
            ->whereNotNull('a.geom')
            ->whereRaw('ST_Overlaps(a.geom, (SELECT geom FROM assets WHERE id = ?))', [$asset->id])
            ->select('a.uuid', 'a.name', 'c.ticker')
            ->get();

        return response()->json(['count' => $rows->count(), 'assets' => $rows]);
    }
}
