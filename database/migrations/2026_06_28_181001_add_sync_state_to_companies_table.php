<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Concurrency guard: a sync run "claims" a company before mutating it.
            $table->uuid('sequence_uuid')->nullable()->after('quoted_at');
            $table->timestamp('sequence_locked_at')->nullable()->after('sequence_uuid');

            // Per-feed cursors — each metric advances independently.
            $table->timestamp('synced_quote_at')->nullable()->after('sequence_locked_at');
            $table->timestamp('synced_cash_debt_at')->nullable()->after('synced_quote_at');
            $table->timestamp('synced_performance_at')->nullable()->after('synced_cash_debt_at');
            $table->timestamp('synced_rvol_at')->nullable()->after('synced_performance_at');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'sequence_uuid', 'sequence_locked_at',
                'synced_quote_at', 'synced_cash_debt_at', 'synced_performance_at', 'synced_rvol_at',
            ]);
        });
    }
};
