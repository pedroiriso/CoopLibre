<?php

namespace Tests\Feature;

use App\Legacy\InscripcionesReadRepository;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InscripcionesPrototypeTest extends TestCase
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
    }

    public function test_inscripciones_index_supports_search_filter_and_links(): void
    {
        $response = $this->get(route('inscripciones.index', ['q' => 'Ana', 'plan' => 100]));

        $response->assertOk();
        $response->assertSee('Listado de inscripciones');
        $response->assertSee('Ana Torres');
        $response->assertSee('Plan Familiar');
        $response->assertDontSee('Bruno Ruiz');
    }

    public function test_inscripciones_show_displays_flags_summary_and_cuotas(): void
    {
        $response = $this->get(route('inscripciones.show', 10));

        $response->assertOk();
        $response->assertSee('Detalle de inscripción');
        $response->assertSee('CERRADA');
        $response->assertSee('Sí');
        $response->assertSee('CIERRE_MANUAL');
        $response->assertSee('No');
        $response->assertSee('Resumen de cuotas');
        $response->assertSee('Valor vigente del modelo');
        $response->assertSee('420.530,00');
        $response->assertSee('Estado operativo 3');
        $response->assertSee(route('cuotas.show', 100), false);
        $response->assertSee(route('cuotas.index', ['q' => 10]), false);
    }

    public function test_inscripciones_show_returns_404_when_missing(): void
    {
        $this->get(route('inscripciones.show', 99999))->assertNotFound();
    }

    public function test_inscripciones_show_labels_known_and_unknown_states(): void
    {
        $this->get(route('inscripciones.show', 10))->assertSee('Suspendida');
        $this->get(route('inscripciones.show', 11))->assertSee('En venta');

        DB::connection('legacy')->table('INSCRIPCIONES')->where('ID', 11)->update(['ESTADO' => 9]);

        $this->get(route('inscripciones.show', 11))->assertSee('Código 9');
    }

    public function test_inscripciones_show_returns_404_for_sentinel_zero(): void
    {
        DB::connection('legacy')->table('INSCRIPCIONES')->insert(['ID' => 0, 'ESTADO' => 1]);

        $this->get(route('inscripciones.show', 0))->assertNotFound();
    }

    public function test_inscripciones_show_summarizes_by_state_code(): void
    {
        $response = $this->get(route('inscripciones.show', 10));

        $response->assertSeeInOrder(['Estado operativo 1', '3', 'Estado operativo 3', '1'], false);
        $response->assertSee('420.530,00');
    }

    public function test_inscripciones_show_displays_vencimiento_mora_amounts_and_fallbacks(): void
    {
        $response = $this->get(route('inscripciones.show', 10));

        $response->assertSee('10/03/2025');
        $response->assertSee('Mora Tipo Cinco');
        $response->assertDontSee('Mora Equivocada');
        $response->assertDontSee('CU-100');
        $response->assertSee('420.530,00');
        $response->assertDontSee('Tipo 77');
        $response->assertDontSee(route('cuotas.show', 104), false);
        $response->assertSeeInOrder([route('cuotas.show', 103), '3', '10/01/2025'], false);
    }

    public function test_inscripciones_show_orders_cuotas_deterministically(): void
    {
        $this->get(route('inscripciones.show', 10))
            ->assertSeeInOrder([route('cuotas.show', 103), route('cuotas.show', 101), route('cuotas.show', 100)], false)
            ->assertDontSee(route('cuotas.show', 104), false);
    }

    public function test_zero_reference_does_not_invent_an_ungenerated_installment_amount(): void
    {
        DB::connection('legacy')->table('VALOR_CUOTA')->insert([
            ['ID' => 1, 'FECHA' => '2025-01-01', 'VALOR' => 111, 'ID_PLAN' => 100, 'ID_MODELO' => 1000],
            ['ID' => 2, 'FECHA' => '2025-03-01', 'VALOR' => 222, 'ID_PLAN' => 100, 'ID_MODELO' => 1000],
        ]);

        $response = $this->get(route('inscripciones.show', 10));

        $response->assertDontSee('$ 111,00', false);
        $response->assertDontSee('$ 222,00', false);
    }

    public function test_only_active_payment_operations_define_the_real_balance(): void
    {
        DB::connection('legacy')->table('T_VAL_PUROS')->insert([
            ['ID' => 1, 'NOMBRE' => 'Cuota Base'],
            ['ID' => 2, 'NOMBRE' => 'Interdeposito'],
            ['ID' => 3, 'NOMBRE' => 'Aguinaldo'],
        ]);
        DB::connection('legacy')->table('VAL_PUROS')->insert([
            ['ID' => 1, 'ID_T_VAL_PUROS' => 1, 'ID_CUOTA' => 103, 'VALOR' => 9850, 'ESTADO' => 1],
            ['ID' => 2, 'ID_T_VAL_PUROS' => 2, 'ID_CUOTA' => 103, 'VALOR' => 4000, 'ESTADO' => 1],
            ['ID' => 3, 'ID_T_VAL_PUROS' => 3, 'ID_CUOTA' => 103, 'VALOR' => 1000, 'ESTADO' => 1],
        ]);
        DB::connection('legacy')->table('PAGOS')->insert([
            ['ID' => 10, 'ESTADO' => 1],
        ]);
        DB::connection('legacy')->table('OPERACIONES')->insert([
            ['ID' => 1, 'ID_PAGO' => 10, 'ID_VAL_PURO' => 1, 'ID_FONDO' => 1, 'IMPORTE' => 2000, 'ESTADO' => 1],
            ['ID' => 2, 'ID_PAGO' => 10, 'ID_VAL_PURO' => 1, 'ID_FONDO' => 2, 'IMPORTE' => 2000, 'ESTADO' => 1],
            ['ID' => 3, 'ID_PAGO' => 10, 'ID_VAL_PURO' => 1, 'ID_FONDO' => 3, 'IMPORTE' => 5850, 'ESTADO' => 1],
            // Generación histórica reemplazada: la operación inactiva no debe contarse.
            ['ID' => 4, 'ID_PAGO' => 10, 'ID_VAL_PURO' => 1, 'ID_FONDO' => 3, 'IMPORTE' => 5850, 'ESTADO' => 0],
            ['ID' => 5, 'ID_PAGO' => 10, 'ID_VAL_PURO' => 2, 'ID_FONDO' => 1, 'IMPORTE' => 4000, 'ESTADO' => 1],
            ['ID' => 6, 'ID_PAGO' => 10, 'ID_VAL_PURO' => 3, 'ID_FONDO' => 1, 'IMPORTE' => 1000, 'ESTADO' => 1],
        ]);

        $response = $this->get(route('inscripciones.show', 10));

        $response->assertOk();
        $response->assertSeeInOrder([
            route('cuotas.show', 103),
            '$ 9.850,00',
            '$ 9.850,00',
            '$ 4.000,00',
            '$ 1.000,00',
            '$ 0,00',
            'Pagada',
        ], false);
    }

    public function test_closed_inscription_keeps_filterable_payment_history_with_named_concepts(): void
    {
        DB::connection('legacy')->table('T_VAL_PUROS')->insert([
            ['ID' => 1, 'NOMBRE' => 'Cuota Base'],
            ['ID' => 5, 'NOMBRE' => 'Mora Anterior S/Casa'],
            ['ID' => 7, 'NOMBRE' => 'Interdeposito'],
        ]);
        DB::connection('legacy')->table('VAL_PUROS')->insert([
            ['ID' => 10, 'ID_T_VAL_PUROS' => 1, 'ID_CUOTA' => 103, 'VALOR' => 9850, 'ESTADO' => 1],
            ['ID' => 11, 'ID_T_VAL_PUROS' => 5, 'ID_CUOTA' => 103, 'VALOR' => 1468.30, 'ESTADO' => 1],
            ['ID' => 12, 'ID_T_VAL_PUROS' => 7, 'ID_CUOTA' => 103, 'VALOR' => 50, 'ESTADO' => 1],
        ]);
        DB::connection('legacy')->table('PAGOS')->insert([
            'ID' => 20,
            'NUM' => 24301,
            'ID_INSCRIPCION' => 10,
            'FECHA' => '2020-02-18',
            'FECHA_CONTABLE' => '2020-02-18',
            'ESTADO' => 1,
        ]);
        DB::connection('legacy')->table('OPERACIONES')->insert([
            ['ID' => 20, 'ID_PAGO' => 20, 'ID_VAL_PURO' => 10, 'IMPORTE' => 4000, 'FECHA' => '2020-02-18', 'ESTADO' => 1],
            ['ID' => 21, 'ID_PAGO' => 20, 'ID_VAL_PURO' => 10, 'IMPORTE' => 5949.70, 'FECHA' => '2020-02-18', 'ESTADO' => 1],
            ['ID' => 22, 'ID_PAGO' => 20, 'ID_VAL_PURO' => 11, 'IMPORTE' => 1468.30, 'FECHA' => '2020-02-18', 'ESTADO' => 1],
            ['ID' => 23, 'ID_PAGO' => 20, 'ID_VAL_PURO' => 12, 'IMPORTE' => 50, 'FECHA' => '2020-02-18', 'ESTADO' => 1],
        ]);

        $history = app(InscripcionesReadRepository::class)
            ->getPaymentHistoryByInscripcionId(10, '2020-02-01', '2020-02-29', 'Mora Anterior S/Casa');
        $baseAllocation = $history->first()->imputaciones->firstWhere('tipo_valor', 'Cuota Base');

        $this->assertSame(9949.70, $baseAllocation->importe);
        $this->assertSame(2, $baseAllocation->movimientos_internos);

        $response = $this->get(route('inscripciones.show', [
            'inscripcion' => 10,
            'pago_desde' => '2020-02-01',
            'pago_hasta' => '2020-02-29',
            'concepto' => 'Mora Anterior S/Casa',
        ]));

        $response->assertOk();
        $response->assertSee('Recibos y conceptos imputados (1)');
        $response->assertSee('Recibo 24301');
        $response->assertSee('Mora Anterior S/Casa');
        $response->assertSee('$ 1.468,30', false);
        $response->assertSee('$ 9.949,70', false);
        $response->assertSee('$ 11.468,00', false);
        $response->assertSee(route('cuotas.show', 103), false);
    }

    public function test_operational_views_hide_blank_future_installments(): void
    {
        DB::connection('legacy')->table('VTO_CUOTAS')->insert([
            ['ID' => 20, 'NUMERO' => 20, 'FECHA_VTO' => '2030-01-10'],
            ['ID' => 21, 'NUMERO' => 21, 'FECHA_VTO' => '2030-02-10'],
        ]);
        DB::connection('legacy')->table('CUOTAS')->insert([
            ['ID' => 120, 'ID_INSCRIPCION' => 10, 'ESTADO' => 1, 'ID_VTO' => 20, 'ID_T_MORA' => 5],
            ['ID' => 121, 'ID_INSCRIPCION' => 11, 'ESTADO' => 1, 'ID_VTO' => 20, 'ID_T_MORA' => 5],
            ['ID' => 122, 'ID_INSCRIPCION' => 11, 'ESTADO' => 1, 'ID_VTO' => 21, 'ID_T_MORA' => 5],
        ]);

        $closed = $this->get(route('inscripciones.show', 10));
        $closed->assertDontSee(route('cuotas.show', 120), false);

        $active = $this->get(route('inscripciones.show', 11));
        $active->assertSee(route('cuotas.show', 121), false);
        $active->assertDontSee(route('cuotas.show', 122), false);
    }

    public function test_legacy_layer_has_no_write_operations(): void
    {
        foreach (glob(app_path('Legacy/*.php')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/->(insert|update|delete|truncate|upsert)\(|\b(INSERT|UPDATE|DELETE)\s/', file_get_contents($file), $file);
        }
    }

    private function createLegacySchema(): void
    {
        DB::connection('legacy')->statement('CREATE TABLE SOCIOS (
            ID INTEGER PRIMARY KEY,
            CODIGO TEXT,
            NOMBRE TEXT,
            DNI TEXT,
            ESTADO INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE PLANES (
            ID INTEGER PRIMARY KEY,
            CODIGO TEXT,
            NOMBRE TEXT,
            ESTADO INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE MODELOS (
            ID INTEGER PRIMARY KEY,
            CODIGO TEXT,
            NOMBRE TEXT,
            ESTADO INTEGER,
            VALOR_CUOTA REAL
        )');

        DB::connection('legacy')->statement('CREATE TABLE INSCRIPCIONES (
            ID INTEGER PRIMARY KEY,
            ID_SOCIO INTEGER,
            ID_PLAN INTEGER,
            ID_MODELO INTEGER,
            ESTADO INTEGER,
            FECHA TEXT,
            CERRADA INTEGER,
            CIERRE_MANUAL INTEGER,
            PAGA_BONO INTEGER,
            CASA_ENTREGADA INTEGER,
            SIS_FECHA_ALTA TEXT,
            SIS_FECHA_MOD TEXT,
            SIS_FECHA_BAJA TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE CUOTAS (
            ID INTEGER PRIMARY KEY,
            ID_INSCRIPCION INTEGER,
            CODIGO TEXT,
            VAL_CUOTA_REF REAL,
            ESTADO INTEGER,
            ID_VTO INTEGER,
            ID_T_MORA INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE VTO_CUOTAS (
            ID INTEGER PRIMARY KEY,
            NUMERO INTEGER,
            FECHA_VTO TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE MORAS (
            ID INTEGER PRIMARY KEY,
            TIPO INTEGER,
            ID_MORA_TIPO INTEGER,
            NOMBRE TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE VALOR_CUOTA (
            ID INTEGER PRIMARY KEY,
            FECHA TEXT,
            VALOR REAL,
            ID_PLAN INTEGER,
            ID_MODELO INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE T_VAL_PUROS (
            ID INTEGER PRIMARY KEY,
            NOMBRE TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE VAL_PUROS (
            ID INTEGER PRIMARY KEY,
            ID_T_VAL_PUROS INTEGER,
            ID_CUOTA INTEGER,
            VALOR REAL,
            ESTADO INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE OPERACIONES (
            ID INTEGER PRIMARY KEY,
            ID_PAGO INTEGER,
            ID_VAL_PURO INTEGER,
            ID_FONDO INTEGER,
            IMPORTE REAL,
            FECHA TEXT,
            ESTADO INTEGER DEFAULT 1
        )');

        DB::connection('legacy')->statement('CREATE TABLE PAGOS (
            ID INTEGER PRIMARY KEY,
            NUM INTEGER,
            ID_INSCRIPCION INTEGER,
            FECHA TEXT,
            FECHA_CONTABLE TEXT,
            ESTADO INTEGER
        )');
    }

    private function seedLegacyData(): void
    {
        DB::connection('legacy')->table('SOCIOS')->insert([
            [
                'ID' => 1,
                'CODIGO' => 'C1',
                'NOMBRE' => 'Ana Torres',
                'DNI' => '30111222',
                'ESTADO' => 2,
            ],
            [
                'ID' => 2,
                'CODIGO' => 'C2',
                'NOMBRE' => 'Bruno Ruiz',
                'DNI' => '28999111',
                'ESTADO' => 2,
            ],
        ]);

        DB::connection('legacy')->table('PLANES')->insert([
            [
                'ID' => 100,
                'CODIGO' => 'P1',
                'NOMBRE' => 'Plan Familiar',
                'ESTADO' => 2,
            ],
            [
                'ID' => 200,
                'CODIGO' => 'P2',
                'NOMBRE' => 'Plan Joven',
                'ESTADO' => 1,
            ],
        ]);

        DB::connection('legacy')->table('MODELOS')->insert([
            [
                'ID' => 1000,
                'CODIGO' => 'M-A',
                'NOMBRE' => 'Modelo A',
                'ESTADO' => 2,
                'VALOR_CUOTA' => 420530,
            ],
            [
                'ID' => 1001,
                'CODIGO' => 'M-B',
                'NOMBRE' => 'Modelo B',
                'ESTADO' => 2,
                'VALOR_CUOTA' => 310000,
            ],
        ]);

        DB::connection('legacy')->table('INSCRIPCIONES')->insert([
            [
                'ID' => 10,
                'ID_SOCIO' => 1,
                'ID_PLAN' => 100,
                'ID_MODELO' => 1000,
                'ESTADO' => 2,
                'FECHA' => '2025-01-12',
                'CERRADA' => 1,
                'CIERRE_MANUAL' => 0,
                'PAGA_BONO' => null,
                'CASA_ENTREGADA' => 1,
                'SIS_FECHA_ALTA' => null,
                'SIS_FECHA_MOD' => null,
                'SIS_FECHA_BAJA' => null,
            ],
            [
                'ID' => 11,
                'ID_SOCIO' => 2,
                'ID_PLAN' => 200,
                'ID_MODELO' => 1001,
                'ESTADO' => 3,
                'FECHA' => '2025-02-15',
                'CERRADA' => 0,
                'CIERRE_MANUAL' => 1,
                'PAGA_BONO' => 0,
                'CASA_ENTREGADA' => 0,
                'SIS_FECHA_ALTA' => null,
                'SIS_FECHA_MOD' => null,
                'SIS_FECHA_BAJA' => null,
            ],
        ]);

        DB::connection('legacy')->table('VTO_CUOTAS')->insert([
            ['ID' => 1, 'NUMERO' => 2, 'FECHA_VTO' => '2025-03-10'],
            ['ID' => 2, 'NUMERO' => 1, 'FECHA_VTO' => '2025-03-10'],
            ['ID' => 3, 'NUMERO' => 3, 'FECHA_VTO' => '2025-01-10'],
        ]);

        DB::connection('legacy')->table('MORAS')->insert([
            ['ID' => 7, 'TIPO' => 5, 'ID_MORA_TIPO' => 9, 'NOMBRE' => 'Mora Tipo Cinco'],
            ['ID' => 5, 'TIPO' => 9, 'ID_MORA_TIPO' => 5, 'NOMBRE' => 'Mora Equivocada'],
        ]);

        DB::connection('legacy')->table('CUOTAS')->insert([
            ['ID' => 100, 'ID_INSCRIPCION' => 10, 'CODIGO' => 'CU-100', 'VAL_CUOTA_REF' => 1000, 'ESTADO' => 1, 'ID_VTO' => 1, 'ID_T_MORA' => 5],
            ['ID' => 101, 'ID_INSCRIPCION' => 10, 'CODIGO' => null, 'VAL_CUOTA_REF' => 500, 'ESTADO' => 3, 'ID_VTO' => 2, 'ID_T_MORA' => 5],
            ['ID' => 103, 'ID_INSCRIPCION' => 10, 'CODIGO' => 'CU-103', 'VAL_CUOTA_REF' => null, 'ESTADO' => 1, 'ID_VTO' => 3, 'ID_T_MORA' => 5],
            ['ID' => 104, 'ID_INSCRIPCION' => 10, 'CODIGO' => 'CU-104', 'VAL_CUOTA_REF' => 0, 'ESTADO' => 1, 'ID_VTO' => 999, 'ID_T_MORA' => 77],
            ['ID' => 102, 'ID_INSCRIPCION' => 11, 'CODIGO' => 'CU-102', 'VAL_CUOTA_REF' => 700, 'ESTADO' => 2, 'ID_VTO' => 1, 'ID_T_MORA' => 5],
        ]);
    }
}
