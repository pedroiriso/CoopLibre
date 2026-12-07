<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('legacy_id')->unique('uq_plans_legacy_id');
            $table->string('name', 80)->nullable();
            $table->unsignedSmallInteger('installments_count')->nullable();
            $table->unsignedTinyInteger('due_day')->nullable();
            $table->unsignedTinyInteger('start_month')->nullable();
            $table->smallInteger('status_code')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status_code', 'idx_plans_status_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
