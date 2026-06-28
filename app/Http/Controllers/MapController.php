<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MapController extends Controller
{
    /**
     * Phase 0 stub: returns an empty GeoJSON FeatureCollection so the frontend
     * map can render. Phase 4 replaces this with real spatial queries
     * (ST_Intersects against the viewport bbox over asset.geometry).
     */
    public function assets(Request $request)
    {
        return response()->json([
            'type' => 'FeatureCollection',
            'features' => [],
        ]);
    }
}
