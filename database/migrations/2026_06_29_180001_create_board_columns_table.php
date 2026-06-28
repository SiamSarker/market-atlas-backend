<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Declares which columns a board view renders, and how. The list endpoint
        // selects/sorts/filters ONLY by what's defined here — config governs the API.
        Schema::create('board_columns', function (Blueprint $table) {
            $table->id();
            $table->string('view');            // companies | assets
            $table->string('key');             // response field name (whitelisted)
            $table->string('source');          // qualified SQL column the key maps to
            $table->string('title');           // display header
            $table->string('type')->default('string'); // string | number | percent | currency
            $table->boolean('sortable')->default(false);
            $table->boolean('filterable')->default(false);
            $table->string('filter_type')->nullable();  // text | range
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['view', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('board_columns');
    }
};
