<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->string('aggregate_type', 80);
            $table->foreignId('aggregate_id');
            $table->string('event_name', 120);
            $table->integer('actor_legacy_user_id')->nullable();
            $table->json('metadata_json')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->nullable();

            $table->index(['aggregate_type', 'aggregate_id'], 'idx_audit_events_aggregate');
            $table->index('event_name', 'idx_audit_events_event_name');
            $table->index('occurred_at', 'idx_audit_events_occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
