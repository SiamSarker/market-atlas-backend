<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Parcel extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    // geom is binary (WKB) — never serialize it directly; read it via ST_AsGeoJSON.
    protected $hidden = ['geom'];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class);
    }
}
