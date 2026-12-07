<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('late_fee_types', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('legacy_id')->unique('uq_late_fee_types_legacy_id');
            $table->integer('type_code')->nullable();
            $table->integer('subtype_code');
            $table->decimal('value_primary', 15, 6)->nullable();
            $table->decimal('value_secondary', 15, 4)->nullable();
            $table->smallInteger('status_code')->nullable();
            $table->timestamps();

            $table->index(['type_code', 'subtype_code'], 'idx_late_fee_types_type_subtype');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('late_fee_types');
    }
};
