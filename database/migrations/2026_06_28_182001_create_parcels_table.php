<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Parcels = generic licence-area polygons (the indexed spatial table).
        // SRID lives in the stored values (4326); MariaDB 10.4 has no column-level
        // SRID constraint, so the column is a plain NOT NULL GEOMETRY with a spatial index.
        Schema::create('parcels', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('ref');                 // tenement/licence identifier
            $table->string('label')->nullable();   // holder / name
            $table->string('source')->nullable();  // upload origin (filename / format)
            $table->geometry('geom');              // NOT NULL
            $table->timestamps();

            $table->spatialIndex('geom');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parcels');
    }
};
