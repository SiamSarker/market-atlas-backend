<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Company;
use Illuminate\Http\Request;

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
}
