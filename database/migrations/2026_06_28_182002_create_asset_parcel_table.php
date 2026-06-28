<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Many-to-many: an asset is made of one or more parcels; a parcel can be
        // shared by several assets (the "shared tenement" case).
        Schema::create('asset_parcel', function (Blueprint $table) {
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parcel_id')->constrained()->cascadeOnDelete();
            $table->primary(['asset_id', 'parcel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_parcel');
    }
};
