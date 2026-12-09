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

        $hasCuil = Schema::hasColumn('SOCIOS', 'CUIL');
        $hasPrefix = Schema::hasColumn('SOCIOS', 'CUIL_PREFIJO');

        if (! $hasCuil || ! $hasPrefix) {
            Schema::table('SOCIOS', function (Blueprint $table) use ($hasCuil, $hasPrefix): void {
                if (! $hasPrefix) {
                    $table->char('CUIL_PREFIJO', 2)->nullable()->after('DNI');
                }

                if (! $hasCuil) {
                    $table->string('CUIL', 13)->nullable()->after('CUIL_PREFIJO');
                }
            });
        }
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['CUIL', 'CUIL_PREFIJO'],
            fn (string $column): bool => Schema::hasColumn('SOCIOS', $column),
        ));

        if ($columns !== []) {
            Schema::table('SOCIOS', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
