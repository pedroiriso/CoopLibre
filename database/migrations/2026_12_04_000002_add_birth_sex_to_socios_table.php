<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('SOCIOS')) {
            return;
        }

        if (! Schema::hasColumn('SOCIOS', 'SEXO_NACIMIENTO')) {
            Schema::table('SOCIOS', function (Blueprint $table): void {
                $table->char('SEXO_NACIMIENTO', 1)->nullable()->after('DNI');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('SOCIOS', 'SEXO_NACIMIENTO')) {
            Schema::table('SOCIOS', fn (Blueprint $table) => $table->dropColumn('SEXO_NACIMIENTO'));
        }
    }
};
