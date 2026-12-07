<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('legacy_id')->unique('uq_installments_legacy_id');
            $table->foreignId('enrollment_id');
            $table->integer('due_schedule_legacy_id')->nullable();
            $table->foreignId('late_fee_type_id');
            $table->decimal('reference_amount', 13, 2)->nullable();
            $table->smallInteger('status_code')->nullable();
            $table->integer('legacy_user_id');
            $table->dateTime('legacy_created_at', 6)->nullable();
            $table->dateTime('legacy_updated_at', 6)->nullable();
            $table->dateTime('legacy_deleted_at', 6)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('enrollment_id', 'idx_installments_enrollment_id');
            $table->index('late_fee_type_id', 'idx_installments_late_fee_type_id');
            $table->index('status_code', 'idx_installments_status_code');

            $table->foreign('enrollment_id', 'fk_installments_enrollment')
                ->references('id')
                ->on('enrollments')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('late_fee_type_id', 'fk_installments_late_fee_type')
                ->references('id')
                ->on('late_fee_types')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installments');
    }
};
