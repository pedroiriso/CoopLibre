<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('legacy_id')->unique('uq_enrollments_legacy_id');
            $table->foreignId('member_id');
            $table->foreignId('plan_id')->nullable();
            $table->foreignId('model_id')->nullable();
            $table->date('enrolled_on')->nullable();
            $table->boolean('is_closed')->nullable();
            $table->boolean('is_manual_close')->nullable();
            $table->boolean('pays_bonus')->nullable();
            $table->boolean('house_delivered')->nullable();
            $table->smallInteger('status_code');
            $table->integer('legacy_user_id');
            $table->dateTime('legacy_created_at', 6)->nullable();
            $table->dateTime('legacy_updated_at', 6)->nullable();
            $table->dateTime('legacy_deleted_at', 6)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('member_id', 'idx_enrollments_member_id');
            $table->index('plan_id', 'idx_enrollments_plan_id');
            $table->index('model_id', 'idx_enrollments_model_id');
            $table->index('status_code', 'idx_enrollments_status_code');

            $table->foreign('member_id', 'fk_enrollments_member')
                ->references('id')
                ->on('members')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('plan_id', 'fk_enrollments_plan')
                ->references('id')
                ->on('plans')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('model_id', 'fk_enrollments_model')
                ->references('id')
                ->on('models')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
