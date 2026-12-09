<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 40)->nullable()->unique()->after('name');
            $table->unsignedBigInteger('legacy_user_id')->nullable()->unique()->after('email');
            $table->string('role', 40)->default('auditor')->after('email');
            $table->boolean('is_demo')->default(false)->after('role');
            $table->index(['role', 'is_demo']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role', 'is_demo']);
            $table->dropUnique(['username']);
            $table->dropUnique(['legacy_user_id']);
            $table->dropColumn(['username', 'legacy_user_id', 'role', 'is_demo']);
        });
    }
};
