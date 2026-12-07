<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('legacy_id')->unique('uq_members_legacy_id');
            $table->string('member_code', 20)->nullable();
            $table->string('full_name', 120)->nullable();
            $table->string('document_number', 20)->nullable();
            $table->boolean('pays_bonus')->nullable();
            $table->smallInteger('status_code')->nullable();
            $table->integer('legacy_user_id')->nullable();
            $table->dateTime('legacy_created_at', 6)->nullable();
            $table->dateTime('legacy_updated_at', 6)->nullable();
            $table->dateTime('legacy_deleted_at', 6)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('member_code', 'idx_members_member_code');
            $table->index('document_number', 'idx_members_document_number');
            $table->index('status_code', 'idx_members_status_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
