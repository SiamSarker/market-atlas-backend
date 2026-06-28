<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->nullable();   // generic: was "commodity"
            $table->string('stage')->nullable();
            $table->double('ownership_pct')->nullable();
            $table->string('region')->nullable();
            $table->text('summary')->nullable();
            // NOTE: asset.geometry (POLYGON = ST_Union of linked parcels) is added in Phase 4 (GIS).
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
