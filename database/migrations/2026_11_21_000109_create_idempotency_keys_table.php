<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->string('scope', 80);
            $table->string('idempotency_key', 120);
            $table->char('request_hash', 64);
            $table->string('resource_type', 80)->nullable();
            $table->foreignId('resource_id')->nullable();
            $table->timestamps();

            $table->unique(['scope', 'idempotency_key'], 'uq_idempotency_scope_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
