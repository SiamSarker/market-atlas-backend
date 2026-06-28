<?php

namespace App\Http\Controllers;

use App\Gis\Dissolver;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Parcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        return Asset::query()
            ->with('company:id,uuid,ticker,name')
            ->orderBy('name')
            ->paginate((int) $request->integer('per_page', 50));
    }

    public function forCompany(Company $company)
    {
        return $company->assets()->orderBy('name')->get();
    }

    public function show(Asset $asset)
    {
        return $asset->load('company:id,uuid,ticker,name');
    }

    /** The parcels currently linked to an asset (with geometry as GeoJSON). */
    public function parcels(Asset $asset)
    {
        $rows = DB::table('parcels')
            ->join('asset_parcel', 'asset_parcel.parcel_id', '=', 'parcels.id')
            ->where('asset_parcel.asset_id', $asset->id)
            ->select('parcels.uuid', 'parcels.ref', 'parcels.label', DB::raw('ST_AsGeoJSON(parcels.geom) as geojson'))
            ->get();

        return $rows->map(fn ($r) => [
            'uuid' => $r->uuid,
            'ref' => $r->ref,
            'label' => $r->label,
            'geometry' => json_decode($r->geojson, true),
        ]);
    }

    /**
     * Link/unlink parcels to an asset, then recompute the dissolved extent (ST_Union)
     * and store it — the "merge polygons on save" behaviour.
     */
    public function setParcels(Request $request, Asset $asset, Dissolver $dissolver)
    {
        $data = $request->validate([
            'parcel_uuids' => ['present', 'array'],
            'parcel_uuids.*' => ['uuid'],
        ]);

        $ids = Parcel::whereIn('uuid', $data['parcel_uuids'])->pluck('id');
        $asset->parcels()->sync($ids);
        $dissolver->recompute($asset->id);

        $extent = DB::table('assets')
            ->where('id', $asset->id)
            ->value(DB::raw('ST_AsGeoJSON(geom)'));

        return response()->json([
            'asset' => $asset->only(['uuid', 'name']),
            'linked' => $ids->count(),
            'extent' => $extent ? json_decode($extent, true) : null,
        ]);
    }
}
