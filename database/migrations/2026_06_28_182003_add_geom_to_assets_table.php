<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The dissolved extent = ST_Union of the asset's linked parcels, precomputed on save.
        // Nullable (an asset may have no parcels yet), so no spatial index here.
        Schema::table('assets', function (Blueprint $table) {
            $table->geometry('geom')->nullable()->after('summary');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('geom');
        });
    }
};
