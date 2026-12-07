<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CuotasPrototypeTest extends TestCase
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

    public function test_cuotas_index_supports_search_and_filters(): void
    {
        $response = $this->get(route('cuotas.index', [
            'q' => 'Ana',
            'plan' => 100,
            'estado' => 3,
        ]));

        $response->assertOk();
        $response->assertSee('Listado de cuotas');
        $response->assertSee('Ana Torres');
        $response->assertSee('Plan Familiar');
        $response->assertSee('1001');
        $response->assertDontSee('1002');
    }

    public function test_cuotas_show_displays_detail_fields_and_audit_dates(): void
    {
        $response = $this->get(route('cuotas.show', 1001));

        $response->assertOk();
        $response->assertSee('Detalle de cuota');
        $response->assertSee('Estado operativo 3');
        $response->assertSee('1.500,00');
        $response->assertSee('ID vencimiento');
        $response->assertSee('ID tipo mora');
        $response->assertSee('20/01/2026 10:30:00');
    }

    public function test_cuota_total_includes_components_and_groups_operations_under_one_receipt(): void
    {
        $response = $this->get(route('cuotas.show', 1001));

        $response->assertOk();
        $response->assertSee('$ 1.540,00');
        $response->assertSee('Cuota Base');
        $response->assertSee('Interdeposito');
        $response->assertSee('Recibo 48836');
        $response->assertSee('Administrativo');
        $response->assertSee('Construcción');
        $response->assertSee('Ver distribución contable por fondo');
        $response->assertSee('Fórmula general 2026');
        $response->assertSee('Pago de prueba');
        $response->assertSee('Pagada');
    }

    public function test_unvalued_future_installment_is_labeled_as_programmed_without_value(): void
    {
        $response = $this->get(route('cuotas.show', 1002));

        $response->assertOk();
        $response->assertSee('Programada sin valor');
        $response->assertSee('Todavía no representa una deuda monetaria');
    }

    public function test_cuotas_index_filters_by_due_date_range(): void
    {
        $response = $this->get(route('cuotas.index', [
            'fecha_tipo' => 'vencimiento',
            'desde' => '2026-02-01',
            'hasta' => '2026-02-28',
        ]));

        $response->assertOk();
        $response->assertSee(route('cuotas.show', 1002), false);
        $response->assertDontSee(route('cuotas.show', 1001), false);
    }

    public function test_cuotas_show_returns_404_when_missing(): void
    {
        $this->get(route('cuotas.show', 99999))->assertNotFound();
    }

    private function createLegacySchema(): void
    {
        DB::connection('legacy')->statement('CREATE TABLE SOCIOS (
            ID INTEGER PRIMARY KEY,
            CODIGO TEXT,
            NOMBRE TEXT,
            DNI TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE PLANES (
            ID INTEGER PRIMARY KEY,
            CODIGO TEXT,
            NOMBRE TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE MODELOS (
            ID INTEGER PRIMARY KEY,
            CODIGO TEXT,
            NOMBRE TEXT,
            VALOR_CUOTA REAL
        )');

        DB::connection('legacy')->statement('CREATE TABLE INSCRIPCIONES (
            ID INTEGER PRIMARY KEY,
            ID_SOCIO INTEGER,
            ID_PLAN INTEGER,
            ID_MODELO INTEGER,
            ESTADO INTEGER,
            FECHA TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE CUOTAS (
            ID INTEGER PRIMARY KEY,
            ID_INSCRIPCION INTEGER,
            ID_VTO INTEGER,
            ID_T_MORA INTEGER,
            VAL_CUOTA_REF REAL,
            ESTADO INTEGER,
            SIS_FECHA_ALTA TEXT,
            SIS_FECHA_MOD TEXT,
            SIS_FECHA_BAJA TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE VTO_CUOTAS (
            ID INTEGER PRIMARY KEY,
            NUMERO INTEGER,
            FECHA_VTO TEXT,
            ID_FORMULA INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE FORMULAS (
            ID INTEGER PRIMARY KEY,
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
            ESTADO INTEGER,
            OBS1 TEXT,
            FECHA TEXT,
            ID_USUARIO INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE OPERACIONES (
            ID INTEGER PRIMARY KEY,
            ID_PAGO INTEGER,
            ID_VAL_PURO INTEGER,
            ID_FONDO INTEGER,
            IMPORTE REAL,
            FECHA TEXT,
            ESTADO INTEGER DEFAULT 1,
            OBS1 TEXT,
            ID_USUARIO INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE PAGOS (
            ID INTEGER PRIMARY KEY,
            NUM INTEGER,
            FECHA TEXT,
            FECHA_CONTABLE TEXT,
            ESTADO INTEGER,
            OBS1 TEXT,
            ID_USUARIO INTEGER,
            PROCB_SECUENCIA TEXT,
            PROCB_CAJERO TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE FONDOS (
            ID INTEGER PRIMARY KEY,
            NOMBRE TEXT
        )');
    }

    private function seedLegacyData(): void
    {
        DB::connection('legacy')->table('SOCIOS')->insert([
            [
                'ID' => -1,
                'CODIGO' => 'S-NEG',
                'NOMBRE' => 'Ana Torres',
                'DNI' => '30111222',
            ],
            [
                'ID' => 2,
                'CODIGO' => 'S-002',
                'NOMBRE' => 'Bruno Ruiz',
                'DNI' => '28999111',
            ],
        ]);

        DB::connection('legacy')->table('PLANES')->insert([
            [
                'ID' => 100,
                'CODIGO' => 'P1',
                'NOMBRE' => 'Plan Familiar',
            ],
            [
                'ID' => 200,
                'CODIGO' => 'P2',
                'NOMBRE' => 'Plan Joven',
            ],
        ]);

        DB::connection('legacy')->table('MODELOS')->insert([
            [
                'ID' => 0,
                'CODIGO' => 'M-0',
                'NOMBRE' => 'Modelo Cero',
                'VALOR_CUOTA' => 0,
            ],
            [
                'ID' => 1001,
                'CODIGO' => 'M-B',
                'NOMBRE' => 'Modelo B',
                'VALOR_CUOTA' => 310000,
            ],
        ]);

        DB::connection('legacy')->table('INSCRIPCIONES')->insert([
            [
                'ID' => 0,
                'ID_SOCIO' => -1,
                'ID_PLAN' => 100,
                'ID_MODELO' => 0,
                'ESTADO' => 1,
                'FECHA' => '2026-01-10',
            ],
            [
                'ID' => 11,
                'ID_SOCIO' => 2,
                'ID_PLAN' => 200,
                'ID_MODELO' => 1001,
                'ESTADO' => 2,
                'FECHA' => '2026-01-12',
            ],
        ]);

        DB::connection('legacy')->table('VTO_CUOTAS')->insert([
            ['ID' => 500, 'NUMERO' => 1, 'FECHA_VTO' => '2026-01-31', 'ID_FORMULA' => 10],
            ['ID' => 501, 'NUMERO' => 2, 'FECHA_VTO' => '2026-02-28', 'ID_FORMULA' => 10],
        ]);

        DB::connection('legacy')->table('FORMULAS')->insert([
            ['ID' => 10, 'NOMBRE' => 'Fórmula general 2026'],
        ]);

        DB::connection('legacy')->table('CUOTAS')->insert([
            [
                'ID' => 1001,
                'ID_INSCRIPCION' => 0,
                'ID_VTO' => 500,
                'ID_T_MORA' => 7,
                'VAL_CUOTA_REF' => 1500,
                'ESTADO' => 3,
                'SIS_FECHA_ALTA' => '2026-01-20 10:30:00',
                'SIS_FECHA_MOD' => null,
                'SIS_FECHA_BAJA' => null,
            ],
            [
                'ID' => 1002,
                'ID_INSCRIPCION' => 11,
                'ID_VTO' => 501,
                'ID_T_MORA' => 8,
                'VAL_CUOTA_REF' => 0,
                'ESTADO' => 2,
                'SIS_FECHA_ALTA' => null,
                'SIS_FECHA_MOD' => null,
                'SIS_FECHA_BAJA' => null,
            ],
        ]);

        DB::connection('legacy')->table('T_VAL_PUROS')->insert([
            ['ID' => 1, 'NOMBRE' => 'Cuota Base'],
            ['ID' => 2, 'NOMBRE' => 'Interdeposito'],
        ]);

        DB::connection('legacy')->table('VAL_PUROS')->insert([
            ['ID' => 2001, 'ID_T_VAL_PUROS' => 1, 'ID_CUOTA' => 1001, 'VALOR' => 1500, 'ESTADO' => 1, 'OBS1' => 'Cuota mensual', 'FECHA' => '2026-01-01', 'ID_USUARIO' => 9],
            ['ID' => 2002, 'ID_T_VAL_PUROS' => 2, 'ID_CUOTA' => 1001, 'VALOR' => 40, 'ESTADO' => 1, 'OBS1' => null, 'FECHA' => '2026-01-01', 'ID_USUARIO' => 9],
        ]);

        DB::connection('legacy')->table('FONDOS')->insert([
            ['ID' => 1, 'NOMBRE' => 'Administrativo'],
            ['ID' => 3, 'NOMBRE' => 'Construcción'],
        ]);

        DB::connection('legacy')->table('PAGOS')->insert([
            ['ID' => 3001, 'NUM' => 48836, 'FECHA' => '2026-01-19', 'FECHA_CONTABLE' => '2026-01-20', 'ESTADO' => 1, 'OBS1' => 'Pago de prueba', 'ID_USUARIO' => 7, 'PROCB_SECUENCIA' => 'SEC-1', 'PROCB_CAJERO' => 'CAJA-1'],
        ]);

        DB::connection('legacy')->table('OPERACIONES')->insert([
            ['ID' => 4001, 'ID_PAGO' => 3001, 'ID_VAL_PURO' => 2001, 'ID_FONDO' => 1, 'IMPORTE' => 500, 'FECHA' => '2026-01-20', 'ESTADO' => 1, 'OBS1' => 'Pago salda fondo', 'ID_USUARIO' => 7],
            ['ID' => 4002, 'ID_PAGO' => 3001, 'ID_VAL_PURO' => 2001, 'ID_FONDO' => 3, 'IMPORTE' => 1000, 'FECHA' => '2026-01-20', 'ESTADO' => 1, 'OBS1' => 'Pago salda fondo', 'ID_USUARIO' => 7],
            ['ID' => 4003, 'ID_PAGO' => 3001, 'ID_VAL_PURO' => 2002, 'ID_FONDO' => 1, 'IMPORTE' => 40, 'FECHA' => '2026-01-20', 'ESTADO' => 1, 'OBS1' => 'Pago salda fondo', 'ID_USUARIO' => 7],
        ]);
    }
}
