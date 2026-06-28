<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_call_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('sequence_uuid')->nullable()->index(); // ties a call to its sync run
            $table->string('type');                             // e.g. synthetic:quote:ACME
            $table->json('request')->nullable();
            $table->json('response')->nullable();
            $table->string('status')->nullable();               // ok | error
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_call_logs');
    }
};
