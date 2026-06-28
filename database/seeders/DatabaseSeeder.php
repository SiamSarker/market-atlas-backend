<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo login: demo@market-atlas.test / password
        User::updateOrCreate(
            ['email' => 'demo@market-atlas.test'],
            ['name' => 'Demo User', 'password' => Hash::make('password')],
        );

        // A handful of generic, synthetic companies + assets so the list and
        // map views aren't empty. Live metrics stay at 0 until the Phase 2
        // sync engine populates them.
        $companies = [
            ['ticker' => 'ACME', 'name' => 'Acme Resources', 'region' => 'North', 'assets' => ['Aurora', 'Borealis']],
            ['ticker' => 'NOVA', 'name' => 'Nova Holdings', 'region' => 'West', 'assets' => ['Comet']],
            ['ticker' => 'ORBX', 'name' => 'Orbex Group', 'region' => 'East', 'assets' => ['Delta', 'Echo', 'Foxtrot']],
            ['ticker' => 'VRTX', 'name' => 'Vertex Industries', 'region' => 'South', 'assets' => ['Gamma']],
        ];

        $categories = ['Alpha', 'Beta', 'Gamma'];
        $stages = ['Exploration', 'Development', 'Production'];

        foreach ($companies as $i => $c) {
            $company = Company::updateOrCreate(
                ['ticker' => $c['ticker']],
                ['name' => $c['name'], 'region' => $c['region']],
            );

            foreach ($c['assets'] as $j => $assetName) {
                Asset::updateOrCreate(
                    ['company_id' => $company->id, 'name' => $assetName],
                    [
                        'category' => $categories[($i + $j) % count($categories)],
                        'stage' => $stages[($i + $j) % count($stages)],
                        'ownership_pct' => 100 - (($i + $j) * 5) % 60,
                        'region' => $c['region'],
                    ],
                );
            }
        }

        // GIS demo parcels + dissolved asset extents (Phase 4).
        $this->call(GisDemoSeeder::class);

        // Config-driven board column definitions (Phase 3).
        $this->call(BoardColumnSeeder::class);
    }
}
