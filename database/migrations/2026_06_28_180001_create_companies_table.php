<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('ticker')->unique();      // generic listing code
            $table->string('name');
            $table->string('region')->nullable();
            $table->text('overview')->nullable();

            // --- live metrics, populated by the sync engine (Phase 2) ---
            $table->double('price')->default(0);
            $table->double('day_pct')->default(0);
            $table->double('week_pct')->default(0);
            $table->double('month_pct')->default(0);
            $table->double('year_pct')->default(0);
            $table->double('ytd_pct')->default(0);
            $table->double('volume')->default(0);
            $table->double('avg_volume')->default(0);
            $table->double('vwap')->default(0);
            $table->double('intraday_rvol')->default(0);
            $table->double('weekly_rvol')->default(0);
            $table->double('shares_on_issue')->default(0);
            $table->double('market_cap')->default(0);
            $table->double('cash')->default(0);
            $table->double('debt')->default(0);
            $table->double('enterprise_value')->default(0);
            $table->double('net_cash')->default(0);
            $table->double('net_cash_pct')->default(0);

            $table->timestamp('quoted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
