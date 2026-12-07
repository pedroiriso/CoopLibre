<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('legacy_id')->unique('uq_payments_legacy_id');
            $table->foreignId('enrollment_id');
            $table->date('payment_date')->nullable();
            $table->date('accounting_date')->nullable();
            $table->smallInteger('status_code')->nullable();
            $table->string('bank_sequence', 40)->nullable();
            $table->string('bank_cashier', 40)->nullable();
            $table->integer('accounting_entry_legacy_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('enrollment_id', 'idx_payments_enrollment_id');
            $table->index('status_code', 'idx_payments_status_code');
            $table->index('bank_sequence', 'idx_payments_bank_sequence');

            $table->foreign('enrollment_id', 'fk_payments_enrollment')
                ->references('id')
                ->on('enrollments')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
