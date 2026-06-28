<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_sequences', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();              // run identifier
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('metric');                    // quote | cash_debt | performance | rvol
            $table->date('business_date');               // logical run date — part of the idempotency key
            $table->string('status')->default('running');// running | completed | failed | skipped
            $table->boolean('issue')->default(false);    // true if it failed → replayable
            $table->text('message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            // The idempotency key: one logical sync per (company, metric, date).
            $table->unique(['company_id', 'metric', 'business_date'], 'sync_idempotency_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_sequences');
    }
};
