<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentSimulationControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.connections.legacy', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        Config::set('database.default', 'legacy');
        DB::purge('legacy');
        $this->withoutVite();

        $this->createLegacySchema();
        $this->seedLegacyData();
        $this->actingAs(User::factory()->make(['role' => UserRole::Administrator]));
    }

    public function test_payment_simulation_lists_inscriptions_without_writing_data(): void
    {
        $response = $this->get(route('pagos-socios.index', ['q' => 'Ana']));

        $response->assertOk();
        $response->assertSee('Ingreso de pago');
        $response->assertSee('Modo simulación');
        $response->assertSee('Ana Torres');
        $response->assertSee('Inscripción 10');
        $response->assertSee('Elegí una inscripción para comenzar');
    }

    public function test_selected_inscription_renders_referential_installment_preview(): void
    {
        $response = $this->get(route('pagos-socios.index', ['inscripcion' => 10]));

        $response->assertOk();
        $response->assertSee('Socio seleccionado');
        $response->assertSee('Plan Familiar');
        $response->assertSee('Valor vigente: $ 0,00', false);
        $response->assertSee('Cuotas operativamente relevantes');
        $response->assertSee('$ 9.850,00', false);
        $response->assertSee('Próxima cuota pendiente');
        $response->assertSee('Generar recibo sin contabilizar');
        $response->assertSee('Confirmar pago');
    }

    public function test_selected_inscription_filters_period_lists_latest_first_and_simulates_amount(): void
    {
        DB::connection('legacy')->table('VTO_CUOTAS')->insert([
            'ID' => 2,
            'NUMERO' => 2,
            'FECHA_VTO' => '2026-09-10',
        ]);
        DB::connection('legacy')->table('CUOTAS')->insert([
            'ID' => 102,
            'ID_INSCRIPCION' => 10,
            'ESTADO' => 1,
            'VAL_CUOTA_REF' => 12000,
            'ID_VTO' => 2,
            'ID_T_MORA' => 1,
        ]);

        $response = $this->get(route('pagos-socios.index', [
            'inscripcion' => 10,
            'cuotas' => [101, 102],
            'importe' => '5000.50',
            'interdeposito' => '4000',
            'medio_pago' => 'transferencia',
            'fecha_pago' => '2026-11-27',
            'desde' => '2025-01-01',
            'hasta' => '2026-12-31',
        ]));

        $response->assertOk();
        $response->assertSeeInOrder([
            route('cuotas.show', 102),
            route('cuotas.show', 101),
        ], false);
        $response->assertSee('Total del recibo');
        $response->assertSee('$ 9.000,50', false);
        $response->assertSee('Previsualización ordenada por vencimiento');
        $response->assertSee('Cuotas operativamente relevantes');
        $response->assertSee('2025-01-01', false);
        $response->assertSee('2026-12-31', false);
    }

    public function test_default_period_uses_august_2026_through_september_2027(): void
    {
        $this->travelTo('2026-11-27');

        $response = $this->get(route('pagos-socios.index', ['inscripcion' => 10]));

        $response->assertOk();
        $response->assertSee('2026-08-01', false);
        $response->assertSee('2027-09-30', false);
        $response->assertSee('No hay cuotas generadas dentro de este período.');
    }

    public function test_missing_selected_inscription_returns_not_found(): void
    {
        $this->get(route('pagos-socios.index', ['inscripcion' => 99999]))->assertNotFound();
    }

    public function test_confirmed_test_payment_creates_session_receipt_without_writing_accounting_tables(): void
    {
        $this->travelTo('2026-11-29 10:15:30');
        $operationsBefore = DB::connection('legacy')->table('OPERACIONES')->count();
        $paymentsBefore = DB::connection('legacy')->table('PAGOS')->count();

        $response = $this->post(route('pagos-socios.confirm'), [
            'q' => 'Ana',
            'inscripcion' => 10,
            'cuotas' => [101],
            'fecha_pago' => '2026-11-29',
            'medio_pago' => 'efectivo',
            'importe' => '5000.50',
            'interdeposito' => '4000',
            'desde' => '2025-01-01',
            'hasta' => '2026-12-31',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('payment_simulation.receipt.reference', 'SIM-20261129-101530');
        $response->assertSessionHas('payment_simulation.receipt.inscripcion_id', 10);
        $response->assertSessionHas('payment_simulation.receipt.total_amount', 9000.5);
        $response->assertSessionHas('payment_simulation.receipt.allocated_amount', 5000.5);
        $response->assertSessionHas('payment_simulation.receipt.interdeposit_amount', 4000.0);
        $this->assertSame($operationsBefore, DB::connection('legacy')->table('OPERACIONES')->count());
        $this->assertSame($paymentsBefore, DB::connection('legacy')->table('PAGOS')->count());

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Recibo de prueba SIM-')
            ->assertSee('Imprimir recibo');
    }

    public function test_confirmation_requires_an_installment_and_positive_amount(): void
    {
        $response = $this->from(route('pagos-socios.index', ['inscripcion' => 10]))
            ->post(route('pagos-socios.confirm'), [
                'inscripcion' => 10,
                'fecha_pago' => '2026-11-29',
                'medio_pago' => 'efectivo',
                'importe' => '0',
                'interdeposito' => '4000',
            ]);

        $response->assertRedirect(route('pagos-socios.index', ['inscripcion' => 10]));
        $response->assertSessionHasErrors(['cuotas', 'importe']);
        $response->assertSessionMissing('payment_simulation.receipt');
    }

    public function test_confirmation_rejects_an_installment_from_another_enrollment(): void
    {
        DB::connection('legacy')->table('CUOTAS')->insert([
            'ID' => 999,
            'ID_INSCRIPCION' => 999,
            'ESTADO' => 1,
            'VAL_CUOTA_REF' => 1000,
            'ID_VTO' => 1,
            'ID_T_MORA' => 1,
        ]);

        $response = $this->from(route('pagos-socios.index', ['inscripcion' => 10]))
            ->post(route('pagos-socios.confirm'), [
                'inscripcion' => 10,
                'cuotas' => [999],
                'fecha_pago' => '2026-11-29',
                'medio_pago' => 'efectivo',
                'importe' => '1000',
                'interdeposito' => '0',
            ]);

        $response->assertRedirect(route('pagos-socios.index', ['inscripcion' => 10]));
        $response->assertSessionHasErrors(['cuotas']);
        $response->assertSessionMissing('payment_simulation.receipt');
    }

    private function createLegacySchema(): void
    {
        DB::connection('legacy')->statement('CREATE TABLE SOCIOS (
            ID INTEGER PRIMARY KEY, CODIGO TEXT, NOMBRE TEXT, DNI TEXT
        )');
        DB::connection('legacy')->statement('CREATE TABLE PLANES (
            ID INTEGER PRIMARY KEY, CODIGO TEXT, NOMBRE TEXT
        )');
        DB::connection('legacy')->statement('CREATE TABLE MODELOS (
            ID INTEGER PRIMARY KEY, CODIGO TEXT, NOMBRE TEXT, VALOR_CUOTA REAL
        )');
        DB::connection('legacy')->statement('CREATE TABLE INSCRIPCIONES (
            ID INTEGER PRIMARY KEY, ID_SOCIO INTEGER, ID_PLAN INTEGER, ID_MODELO INTEGER,
            FECHA TEXT, ESTADO INTEGER, CERRADA INTEGER, CIERRE_MANUAL INTEGER,
            PAGA_BONO INTEGER, CASA_ENTREGADA INTEGER
        )');
        DB::connection('legacy')->statement('CREATE TABLE CUOTAS (
            ID INTEGER PRIMARY KEY, ID_INSCRIPCION INTEGER, ESTADO INTEGER,
            VAL_CUOTA_REF REAL, ID_VTO INTEGER, ID_T_MORA INTEGER
        )');
        DB::connection('legacy')->statement('CREATE TABLE VTO_CUOTAS (
            ID INTEGER PRIMARY KEY, NUMERO INTEGER, FECHA_VTO TEXT
        )');
        DB::connection('legacy')->statement('CREATE TABLE MORAS (
            ID INTEGER PRIMARY KEY, TIPO INTEGER, NOMBRE TEXT
        )');
        DB::connection('legacy')->statement('CREATE TABLE VALOR_CUOTA (
            ID INTEGER PRIMARY KEY, FECHA TEXT, VALOR REAL, ID_PLAN INTEGER, ID_MODELO INTEGER
        )');
        DB::connection('legacy')->statement('CREATE TABLE T_VAL_PUROS (
            ID INTEGER PRIMARY KEY, NOMBRE TEXT
        )');
        DB::connection('legacy')->statement('CREATE TABLE VAL_PUROS (
            ID INTEGER PRIMARY KEY, ID_T_VAL_PUROS INTEGER, ID_CUOTA INTEGER,
            VALOR REAL, ESTADO INTEGER
        )');
        DB::connection('legacy')->statement('CREATE TABLE PAGOS (
            ID INTEGER PRIMARY KEY, ESTADO INTEGER
        )');
        DB::connection('legacy')->statement('CREATE TABLE OPERACIONES (
            ID INTEGER PRIMARY KEY, ID_PAGO INTEGER, ID_VAL_PURO INTEGER,
            ID_FONDO INTEGER, IMPORTE REAL, FECHA TEXT, ESTADO INTEGER
        )');
    }

    private function seedLegacyData(): void
    {
        DB::connection('legacy')->table('SOCIOS')->insert([
            'ID' => 1,
            'CODIGO' => 'S-001',
            'NOMBRE' => 'Ana Torres',
            'DNI' => '30111222',
        ]);
        DB::connection('legacy')->table('PLANES')->insert([
            'ID' => 100,
            'CODIGO' => 'P1',
            'NOMBRE' => 'Plan Familiar',
        ]);
        DB::connection('legacy')->table('MODELOS')->insert([
            'ID' => 1000,
            'CODIGO' => 'M1',
            'NOMBRE' => 'Modelo A',
            'VALOR_CUOTA' => 0,
        ]);
        DB::connection('legacy')->table('INSCRIPCIONES')->insert([
            'ID' => 10,
            'ID_SOCIO' => 1,
            'ID_PLAN' => 100,
            'ID_MODELO' => 1000,
            'FECHA' => '2025-01-10',
            'ESTADO' => 1,
            'CERRADA' => 0,
            'CIERRE_MANUAL' => 0,
            'PAGA_BONO' => 0,
            'CASA_ENTREGADA' => 0,
        ]);
        DB::connection('legacy')->table('VTO_CUOTAS')->insert([
            'ID' => 1,
            'NUMERO' => 1,
            'FECHA_VTO' => '2025-02-10',
        ]);
        DB::connection('legacy')->table('CUOTAS')->insert([
            'ID' => 101,
            'ID_INSCRIPCION' => 10,
            'ESTADO' => 1,
            'VAL_CUOTA_REF' => 9850,
            'ID_VTO' => 1,
            'ID_T_MORA' => 1,
        ]);
    }
}
