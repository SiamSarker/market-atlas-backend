<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Asset extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    // geom (the dissolved extent) is binary — read it via ST_AsGeoJSON, never serialize raw.
    protected $hidden = ['geom'];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function parcels(): BelongsToMany
    {
        return $this->belongsToMany(Parcel::class);
    }
}
