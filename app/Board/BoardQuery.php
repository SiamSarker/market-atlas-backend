<?php

namespace App\Board;

use App\Models\BoardColumn;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The config-driven board engine.
 *
 * Columns are declared in `board_columns` (data, not code). This builds the list
 * query from that config + a per-field sort/filter payload, and rejects any sort
 * or filter on a column that isn't configured/allowed — the config governs the API.
 */
class BoardQuery
{
    /** Supported views → base query factories. */
    private function base(string $view): \Illuminate\Database\Query\Builder
    {
        return match ($view) {
            'companies' => DB::table('companies as c'),
            'assets' => DB::table('assets as a')->join('companies as c', 'c.id', '=', 'a.company_id'),
            default => throw ValidationException::withMessages(['view' => "Unknown board view: {$view}"]),
        };
    }

    public function columns(string $view): \Illuminate\Support\Collection
    {
        $cols = BoardColumn::where('view', $view)->orderBy('position')->get();
        if ($cols->isEmpty()) {
            throw ValidationException::withMessages(['view' => "Unknown board view: {$view}"]);
        }

        return $cols;
    }

    /**
     * @param  array  $filters  key => {sort?: asc|desc, min?, max?, contains?}
     * @return array{columns: array, rows: array, meta: array}
     */
    public function list(string $view, array $filters, int $page, int $perPage): array
    {
        $columns = $this->columns($view);
        $byKey = $columns->keyBy('key');

        $query = $this->base($view);
        $query->select($columns->map(fn (BoardColumn $c) => DB::raw("{$c->source} as `{$c->key}`"))->all());

        $orderings = [];
        foreach ($filters as $key => $spec) {
            $col = $byKey->get($key);
            if (! $col) {
                throw ValidationException::withMessages(["filters.$key" => "Unknown column: {$key}"]);
            }
            $spec = is_array($spec) ? $spec : [];

            // Sorting — only if the column is configured sortable.
            if (! empty($spec['sort'])) {
                if (! $col->sortable) {
                    throw ValidationException::withMessages(["filters.$key.sort" => "Column not sortable: {$key}"]);
                }
                $dir = strtolower($spec['sort']) === 'desc' ? 'desc' : 'asc';
                $orderings[] = [$col->source, $dir];
            }

            // Filtering — only if the column is configured filterable.
            $hasFilter = isset($spec['contains']) || isset($spec['min']) || isset($spec['max']);
            if ($hasFilter && ! $col->filterable) {
                throw ValidationException::withMessages(["filters.$key" => "Column not filterable: {$key}"]);
            }
            if ($col->filterable && $col->filter_type === 'text' && isset($spec['contains']) && $spec['contains'] !== '') {
                $query->where($col->source, 'like', '%'.$spec['contains'].'%');
            }
            if ($col->filterable && $col->filter_type === 'range') {
                if (isset($spec['min']) && $spec['min'] !== '') {
                    $query->where($col->source, '>=', (float) $spec['min']);
                }
                if (isset($spec['max']) && $spec['max'] !== '') {
                    $query->where($col->source, '<=', (float) $spec['max']);
                }
            }
        }

        // Stable default ordering by the first column when none requested.
        if ($orderings === []) {
            $orderings[] = [$columns->first()->source, 'asc'];
        }
        foreach ($orderings as [$source, $dir]) {
            $query->orderBy($source, $dir);
        }

        $paginator = $query->paginate(perPage: $perPage, page: $page);

        return [
            'columns' => $columns->map->toPublicArray()->all(),
            'rows' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }
}
