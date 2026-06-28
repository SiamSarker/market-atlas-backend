<?php

namespace App\Http\Controllers;

use App\Board\BoardQuery;
use Illuminate\Http\Request;

class BoardController extends Controller
{
    public function __construct(private readonly BoardQuery $board) {}

    /** The column definitions the frontend should render for a view. */
    public function columns(string $view)
    {
        return response()->json([
            'view' => $view,
            'columns' => $this->board->columns($view)->map->toPublicArray(),
        ]);
    }

    /** Paginated rows for a view, with a dynamic sort/filter payload. */
    public function list(Request $request, string $view)
    {
        $data = $request->validate([
            'filters' => ['sometimes', 'array'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json($this->board->list(
            $view,
            $data['filters'] ?? [],
            (int) ($data['page'] ?? 1),
            (int) ($data['per_page'] ?? 25),
        ));
    }
}
