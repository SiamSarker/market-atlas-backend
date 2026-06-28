<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BoardColumn extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'sortable' => 'boolean',
        'filterable' => 'boolean',
        'position' => 'integer',
    ];

    /** The public (frontend-facing) shape — note `source` is intentionally NOT exposed. */
    public function toPublicArray(): array
    {
        return [
            'key' => $this->key,
            'title' => $this->title,
            'type' => $this->type,
            'sortable' => $this->sortable,
            'filterable' => $this->filterable,
            'filter_type' => $this->filter_type,
        ];
    }
}
