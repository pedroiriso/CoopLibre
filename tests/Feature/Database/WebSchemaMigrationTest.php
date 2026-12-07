<?php

namespace Tests\Feature\Database;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WebSchemaMigrationTest extends TestCase
{
    #[Test]
    public function migration_files_for_web_schema_are_present_and_ordered(): void
    {
        $expectedFiles = [
            '2026_11_21_000100_create_plans_table.php',
            '2026_11_21_000101_create_models_table.php',
            '2026_11_21_000102_create_late_fee_types_table.php',
            '2026_11_21_000103_create_members_table.php',
            '2026_11_21_000104_create_enrollments_table.php',
            '2026_11_21_000105_create_installments_table.php',
            '2026_11_21_000106_create_payments_table.php',
            '2026_11_21_000107_create_receipts_table.php',
            '2026_11_21_000108_create_payment_allocations_table.php',
            '2026_11_21_000109_create_idempotency_keys_table.php',
            '2026_11_21_000110_create_audit_events_table.php',
        ];

        $migrationPaths = array_map(
            static fn (string $file): string => database_path('migrations/'.$file),
            $expectedFiles,
        );

        foreach ($migrationPaths as $migrationPath) {
            $this->assertFileExists($migrationPath);
        }

        $sortedPaths = $migrationPaths;
        sort($sortedPaths);

        $this->assertSame($sortedPaths, $migrationPaths);

        $legacyMigrationPath = database_path('migrations/2026_11_19_000001_create_coopteba_legacy_schema.php');

        foreach ($migrationPaths as $migrationPath) {
            $this->assertGreaterThan($legacyMigrationPath, $migrationPath);
        }
    }

    #[Test]
    public function migration_sources_define_essential_schema_constraints(): void
    {
        $sourceByFile = [
            '2026_11_21_000100_create_plans_table.php' => [
                "Schema::create('plans'",
                "->unique('uq_plans_legacy_id')",
                "->index('status_code', 'idx_plans_status_code')",
            ],
            '2026_11_21_000101_create_models_table.php' => [
                "Schema::create('models'",
                "->foreign('plan_id', 'fk_models_plan')",
                '->restrictOnDelete()',
                '->cascadeOnUpdate()',
            ],
            '2026_11_21_000102_create_late_fee_types_table.php' => [
                "Schema::create('late_fee_types'",
                'idx_late_fee_types_type_subtype',
            ],
            '2026_11_21_000103_create_members_table.php' => [
                "Schema::create('members'",
                "->unique('uq_members_legacy_id')",
                '->softDeletes()',
            ],
            '2026_11_21_000104_create_enrollments_table.php' => [
                "Schema::create('enrollments'",
                "->foreign('member_id', 'fk_enrollments_member')",
                "->foreign('plan_id', 'fk_enrollments_plan')",
                "->foreign('model_id', 'fk_enrollments_model')",
                '->nullOnDelete()',
            ],
            '2026_11_21_000105_create_installments_table.php' => [
                "Schema::create('installments'",
                "->foreign('enrollment_id', 'fk_installments_enrollment')",
                "->foreign('late_fee_type_id', 'fk_installments_late_fee_type')",
            ],
            '2026_11_21_000106_create_payments_table.php' => [
                "Schema::create('payments'",
                "->foreign('enrollment_id', 'fk_payments_enrollment')",
                'idx_payments_bank_sequence',
            ],
            '2026_11_21_000107_create_receipts_table.php' => [
                "Schema::create('receipts'",
                "->unique('payment_id', 'uq_receipts_payment_id')",
                "->unique(['point_of_sale', 'receipt_number', 'receipt_type_id'], 'uq_receipts_business')",
                "->foreign('payment_id', 'fk_receipts_payment')",
                '->cascadeOnDelete()',
            ],
            '2026_11_21_000108_create_payment_allocations_table.php' => [
                "Schema::create('payment_allocations'",
                "->foreign('payment_id', 'fk_payment_allocations_payment')",
                "->foreign('installment_id', 'fk_payment_allocations_installment')",
                'legacy-val-puros-v1',
                'source_value_legacy_id',
            ],
            '2026_11_21_000109_create_idempotency_keys_table.php' => [
                "Schema::create('idempotency_keys'",
                "->unique(['scope', 'idempotency_key'], 'uq_idempotency_scope_key')",
            ],
            '2026_11_21_000110_create_audit_events_table.php' => [
                "Schema::create('audit_events'",
                'idx_audit_events_aggregate',
                'idx_audit_events_event_name',
                'idx_audit_events_occurred_at',
            ],
        ];

        foreach ($sourceByFile as $file => $mustContain) {
            $source = file_get_contents(database_path('migrations/'.$file));

            $this->assertNotFalse($source);

            foreach ($mustContain as $snippet) {
                $this->assertStringContainsString($snippet, $source, sprintf('Missing snippet [%s] in %s', $snippet, $file));
            }
        }
    }
}
