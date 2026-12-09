<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = '2026-12-09 12:00:00';

        DB::transaction(function () use ($now): void {
            User::query()->updateOrCreate(
                ['email' => 'demo@cooplibre.test'],
                [
                    'name' => 'Administración Demo',
                    'username' => 'demo',
                    'password' => Hash::make('cooplibre-demo'),
                    'legacy_user_id' => null,
                    'role' => UserRole::Administrator,
                    'is_demo' => true,
                ],
            );

            $this->upsert('plans', [
                ['id' => 1, 'legacy_id' => 9001, 'name' => 'Plan Horizonte', 'installments_count' => 120, 'due_day' => 10, 'start_month' => 3, 'status_code' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'legacy_id' => 9002, 'name' => 'Plan Comunidad', 'installments_count' => 96, 'due_day' => 15, 'start_month' => 6, 'status_code' => 1, 'created_at' => $now, 'updated_at' => $now],
            ]);

            $this->upsert('models', [
                ['id' => 1, 'legacy_id' => 9101, 'plan_id' => 1, 'name' => 'Vivienda Semilla', 'installment_base_amount' => 185000, 'insurance_amount' => 3500, 'status_code' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'legacy_id' => 9102, 'plan_id' => 2, 'name' => 'Vivienda Encuentro', 'installment_base_amount' => 242000, 'insurance_amount' => 4200, 'status_code' => 1, 'created_at' => $now, 'updated_at' => $now],
            ]);

            $this->upsert('late_fee_types', [
                ['id' => 1, 'legacy_id' => 9201, 'type_code' => 1, 'subtype_code' => 1, 'value_primary' => 0.0015, 'value_secondary' => 0, 'status_code' => 1, 'created_at' => $now, 'updated_at' => $now],
            ]);

            $this->upsert('members', [
                ['id' => 1, 'legacy_id' => 9301, 'member_code' => 'DEM-001', 'full_name' => 'Marina Ejemplo', 'document_number' => '30000001', 'pays_bonus' => true, 'status_code' => 1, 'legacy_user_id' => null, 'legacy_created_at' => null, 'legacy_updated_at' => null, 'legacy_deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'legacy_id' => 9302, 'member_code' => 'DEM-002', 'full_name' => 'Tomás Muestra', 'document_number' => '30000002', 'pays_bonus' => false, 'status_code' => 1, 'legacy_user_id' => null, 'legacy_created_at' => null, 'legacy_updated_at' => null, 'legacy_deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 3, 'legacy_id' => 9303, 'member_code' => 'DEM-003', 'full_name' => 'Sol Cooperativa', 'document_number' => '30000003', 'pays_bonus' => true, 'status_code' => 1, 'legacy_user_id' => null, 'legacy_created_at' => null, 'legacy_updated_at' => null, 'legacy_deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ]);

            $this->upsert('enrollments', [
                ['id' => 1, 'legacy_id' => 9401, 'member_id' => 1, 'plan_id' => 1, 'model_id' => 1, 'enrolled_on' => '2026-03-01', 'is_closed' => false, 'is_manual_close' => false, 'pays_bonus' => true, 'house_delivered' => false, 'status_code' => 1, 'legacy_user_id' => 0, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'legacy_id' => 9402, 'member_id' => 2, 'plan_id' => 2, 'model_id' => 2, 'enrolled_on' => '2026-06-01', 'is_closed' => false, 'is_manual_close' => false, 'pays_bonus' => false, 'house_delivered' => false, 'status_code' => 1, 'legacy_user_id' => 0, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 3, 'legacy_id' => 9403, 'member_id' => 3, 'plan_id' => 1, 'model_id' => 1, 'enrolled_on' => '2026-08-01', 'is_closed' => false, 'is_manual_close' => false, 'pays_bonus' => true, 'house_delivered' => false, 'status_code' => 1, 'legacy_user_id' => 0, 'created_at' => $now, 'updated_at' => $now],
            ]);

            $this->upsert('installments', [
                ['id' => 1, 'legacy_id' => 9501, 'enrollment_id' => 1, 'due_schedule_legacy_id' => null, 'late_fee_type_id' => 1, 'reference_amount' => 188500, 'status_code' => 1, 'legacy_user_id' => 0, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'legacy_id' => 9502, 'enrollment_id' => 1, 'due_schedule_legacy_id' => null, 'late_fee_type_id' => 1, 'reference_amount' => 188500, 'status_code' => 2, 'legacy_user_id' => 0, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 3, 'legacy_id' => 9503, 'enrollment_id' => 2, 'due_schedule_legacy_id' => null, 'late_fee_type_id' => 1, 'reference_amount' => 246200, 'status_code' => 1, 'legacy_user_id' => 0, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 4, 'legacy_id' => 9504, 'enrollment_id' => 3, 'due_schedule_legacy_id' => null, 'late_fee_type_id' => 1, 'reference_amount' => 188500, 'status_code' => 1, 'legacy_user_id' => 0, 'created_at' => $now, 'updated_at' => $now],
            ]);

            $this->upsert('payments', [
                ['id' => 1, 'legacy_id' => 9601, 'enrollment_id' => 1, 'payment_date' => '2026-11-10', 'accounting_date' => '2026-11-10', 'status_code' => 1, 'bank_sequence' => 'DEMO-0001', 'bank_cashier' => 'Caja demostración', 'accounting_entry_legacy_id' => null, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'legacy_id' => 9602, 'enrollment_id' => 2, 'payment_date' => '2026-11-15', 'accounting_date' => '2026-11-15', 'status_code' => 1, 'bank_sequence' => 'DEMO-0002', 'bank_cashier' => 'Transferencia demo', 'accounting_entry_legacy_id' => null, 'created_at' => $now, 'updated_at' => $now],
            ]);

            $this->upsert('receipts', [
                ['id' => 1, 'payment_id' => 1, 'point_of_sale' => 1, 'receipt_number' => 101, 'receipt_type_id' => 1, 'issued_on' => '2026-11-10', 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'payment_id' => 2, 'point_of_sale' => 1, 'receipt_number' => 102, 'receipt_type_id' => 1, 'issued_on' => '2026-11-15', 'created_at' => $now, 'updated_at' => $now],
            ]);

            $this->upsert('payment_allocations', [
                ['id' => 1, 'legacy_id' => 9701, 'payment_id' => 1, 'installment_id' => 1, 'source_value_legacy_id' => 9801, 'resolution_rule_version' => 'cooplibre-demo-v1', 'allocated_amount' => 185000, 'allocation_date' => '2026-11-10', 'status_code' => 1, 'fund_legacy_id' => null, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'legacy_id' => 9702, 'payment_id' => 1, 'installment_id' => 1, 'source_value_legacy_id' => 9802, 'resolution_rule_version' => 'cooplibre-demo-v1', 'allocated_amount' => 3500, 'allocation_date' => '2026-11-10', 'status_code' => 1, 'fund_legacy_id' => null, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 3, 'legacy_id' => 9703, 'payment_id' => 2, 'installment_id' => 3, 'source_value_legacy_id' => 9803, 'resolution_rule_version' => 'cooplibre-demo-v1', 'allocated_amount' => 246200, 'allocation_date' => '2026-11-15', 'status_code' => 1, 'fund_legacy_id' => null, 'created_at' => $now, 'updated_at' => $now],
            ]);

            $this->upsert('audit_events', [
                ['id' => 1, 'aggregate_type' => 'payment', 'aggregate_id' => 1, 'event_name' => 'payment.registered', 'actor_legacy_user_id' => null, 'metadata_json' => json_encode(['source' => 'synthetic-demo', 'receipt' => '0001-00000101'], JSON_THROW_ON_ERROR), 'occurred_at' => '2026-11-10 10:30:00', 'created_at' => $now],
                ['id' => 2, 'aggregate_type' => 'payment', 'aggregate_id' => 1, 'event_name' => 'payment.allocated', 'actor_legacy_user_id' => null, 'metadata_json' => json_encode(['source' => 'synthetic-demo', 'allocations' => 2], JSON_THROW_ON_ERROR), 'occurred_at' => '2026-11-10 10:30:01', 'created_at' => $now],
            ]);

            $this->upsert('idempotency_keys', [
                ['id' => 1, 'scope' => 'payments.demo', 'idempotency_key' => 'demo-payment-0001', 'request_hash' => hash('sha256', 'cooplibre-synthetic-payment-0001'), 'resource_type' => 'payment', 'resource_id' => 1, 'created_at' => $now, 'updated_at' => $now],
            ]);
        });
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function upsert(string $table, array $rows): void
    {
        foreach ($rows as $row) {
            DB::table($table)->updateOrInsert(['id' => $row['id']], $row);
        }
    }
}
