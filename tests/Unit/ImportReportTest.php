<?php

namespace Tests\Unit;

use App\Import\ImportReport;
use PHPUnit\Framework\TestCase;

class ImportReportTest extends TestCase
{
    public function test_report_has_a_stable_csv_shape(): void
    {
        $report = new ImportReport('SOCIOS', 496, 496, 496, 0, 1200, 'ok');

        $this->assertSame(
            ['SOCIOS', 496, 496, 496, 0, 1200, 'ok', ''],
            $report->toCsvRow(),
        );
    }

    public function test_import_order_contains_83_unique_tables(): void
    {
        $tables = file(
            dirname(__DIR__, 2).'/tools/migration/import-order-83-tables.txt',
            FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES,
        );

        $this->assertIsArray($tables);
        $this->assertCount(83, $tables);
        $this->assertCount(83, array_unique($tables));
        $this->assertContains('SOCIOS', $tables);
        $this->assertContains('OPERACIONES', $tables);
    }
}
