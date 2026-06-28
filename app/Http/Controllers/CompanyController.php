<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    /** Paginated list of companies with their live (synced) metrics. */
    public function index(Request $request)
    {
        return Company::query()
            ->withCount('assets')
            ->orderBy('ticker')
            ->paginate((int) $request->integer('per_page', 25));
    }

    public function show(Company $company)
    {
        return $company->load('assets');
    }
}
