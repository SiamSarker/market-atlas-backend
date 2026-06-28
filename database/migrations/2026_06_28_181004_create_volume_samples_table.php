<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Daily volume history — the rolling baseline that RVol is computed against.
        Schema::create('volume_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('sample_date');
            $table->double('volume')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'sample_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volume_samples');
    }
};
