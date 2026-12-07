<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id');
            $table->integer('point_of_sale')->nullable();
            $table->integer('receipt_number')->nullable();
            $table->integer('receipt_type_id')->nullable();
            $table->date('issued_on')->nullable();
            $table->timestamps();

            $table->unique('payment_id', 'uq_receipts_payment_id');
            $table->unique(['point_of_sale', 'receipt_number', 'receipt_type_id'], 'uq_receipts_business');

            $table->foreign('payment_id', 'fk_receipts_payment')
                ->references('id')
                ->on('payments')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
