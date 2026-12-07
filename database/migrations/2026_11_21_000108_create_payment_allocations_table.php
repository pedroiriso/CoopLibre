<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('legacy_id')->unique('uq_payment_allocations_legacy_id');
            $table->foreignId('payment_id');
            $table->foreignId('installment_id');
            $table->integer('source_value_legacy_id');
            $table->string('resolution_rule_version', 40)->default('legacy-val-puros-v1');
            $table->decimal('allocated_amount', 13, 2)->nullable();
            $table->date('allocation_date')->nullable();
            $table->smallInteger('status_code')->nullable();
            $table->integer('fund_legacy_id')->nullable();
            $table->timestamps();

            $table->index('payment_id', 'idx_payment_allocations_payment_id');
            $table->index('installment_id', 'idx_payment_allocations_installment_id');
            $table->index('status_code', 'idx_payment_allocations_status_code');

            $table->foreign('payment_id', 'fk_payment_allocations_payment')
                ->references('id')
                ->on('payments')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('installment_id', 'fk_payment_allocations_installment')
                ->references('id')
                ->on('installments')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
    }
};
