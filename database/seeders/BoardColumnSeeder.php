<?php

namespace Database\Seeders;

use App\Models\BoardColumn;
use Illuminate\Database\Seeder;

class BoardColumnSeeder extends Seeder
{
    public function run(): void
    {
        // view, key, source, title, type, sortable, filterable, filter_type
        $defs = [
            // --- companies view ---
            ['companies', 'ticker', 'c.ticker', 'Ticker', 'string', true, true, 'text'],
            ['companies', 'name', 'c.name', 'Company', 'string', true, true, 'text'],
            ['companies', 'region', 'c.region', 'Region', 'string', true, true, 'text'],
            ['companies', 'price', 'c.price', 'Price', 'number', true, true, 'range'],
            ['companies', 'day_pct', 'c.day_pct', 'Day %', 'percent', true, true, 'range'],
            ['companies', 'market_cap', 'c.market_cap', 'Market Cap', 'currency', true, true, 'range'],
            ['companies', 'net_cash_pct', 'c.net_cash_pct', 'Net Cash %', 'percent', true, true, 'range'],
            ['companies', 'intraday_rvol', 'c.intraday_rvol', 'RVol', 'number', true, true, 'range'],

            // --- assets view ---
            ['assets', 'name', 'a.name', 'Asset', 'string', true, true, 'text'],
            ['assets', 'company', 'c.ticker', 'Company', 'string', true, true, 'text'],
            ['assets', 'category', 'a.category', 'Category', 'string', true, true, 'text'],
            ['assets', 'stage', 'a.stage', 'Stage', 'string', true, true, 'text'],
            ['assets', 'ownership_pct', 'a.ownership_pct', 'Ownership %', 'percent', true, true, 'range'],
            ['assets', 'region', 'a.region', 'Region', 'string', true, true, 'text'],
        ];

        foreach ($defs as $i => [$view, $key, $source, $title, $type, $sortable, $filterable, $filterType]) {
            BoardColumn::updateOrCreate(
                ['view' => $view, 'key' => $key],
                [
                    'source' => $source,
                    'title' => $title,
                    'type' => $type,
                    'sortable' => $sortable,
                    'filterable' => $filterable,
                    'filter_type' => $filterType,
                    'position' => $i,
                ],
            );
        }
    }
}
