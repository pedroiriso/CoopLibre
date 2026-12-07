<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('models', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('legacy_id')->unique('uq_models_legacy_id');
            $table->foreignId('plan_id');
            $table->string('name', 80)->nullable();
            $table->decimal('installment_base_amount', 13, 2);
            $table->decimal('insurance_amount', 13, 2)->nullable();
            $table->smallInteger('status_code')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('plan_id', 'idx_models_plan_id');
            $table->index('status_code', 'idx_models_status_code');

            $table->foreign('plan_id', 'fk_models_plan')
                ->references('id')
                ->on('plans')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('models');
    }
};
