<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlanesPrototypeTest extends TestCase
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

    public function test_planes_index_supports_search_and_counts(): void
    {
        $response = $this->get(route('planes.index', ['q' => 'Familiar']));

        $response->assertOk();
        $response->assertSee('Plan Familiar');
        $response->assertDontSee('Plan Joven');
        $response->assertSee('1');
    }

    public function test_planes_show_displays_data_modelos_and_socios(): void
    {
        $response = $this->get(route('planes.show', 1));

        $response->assertOk();
        $response->assertSee('Detalle del plan');
        $response->assertSee('Plan Familiar');
        $response->assertSee('Modelo A');
        $response->assertSee('Ana Torres');
    }

    public function test_planes_show_returns_404_when_missing(): void
    {
        $this->get(route('planes.show', 99999))->assertNotFound();
    }

    private function createLegacySchema(): void
    {
        DB::connection('legacy')->statement('CREATE TABLE PLANES (
            ID INTEGER PRIMARY KEY,
            NOMBRE TEXT,
            CANT_SOCIOS INTEGER,
            CANT_CUOTAS INTEGER,
            CODIGO TEXT,
            FECHA TEXT,
            ESTADO INTEGER,
            OBS1 TEXT,
            ANIO_INICIO INTEGER,
            DIA_VTO INTEGER,
            MES_INICIO INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE MODELOS (
            ID INTEGER PRIMARY KEY,
            CODIGO TEXT,
            NOMBRE TEXT,
            OBS1 TEXT,
            AMBIENTES INTEGER,
            PISOS INTEGER,
            SUPERFICIE REAL,
            VALOR_POR_METRO REAL,
            ID_PLAN INTEGER,
            VALOR_CUOTA REAL,
            ESTADO INTEGER,
            FECHA TEXT,
            ABREVIA TEXT,
            VALOR_SEGURO REAL
        )');

        DB::connection('legacy')->statement('CREATE TABLE SOCIOS (
            ID INTEGER PRIMARY KEY,
            CODIGO TEXT,
            NOMBRE TEXT,
            DNI TEXT,
            ESTADO INTEGER,
            SIS_FECHA_ALTA TEXT,
            TELEFONO1 TEXT,
            EMAIL1 TEXT,
            DOMICILIO TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE INSCRIPCIONES (
            ID INTEGER PRIMARY KEY,
            ID_PLAN INTEGER,
            ID_MODELO INTEGER,
            ID_SOCIO INTEGER,
            FECHA TEXT,
            ESTADO INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE CUOTAS (
            ID INTEGER PRIMARY KEY,
            ID_INSCRIPCION INTEGER,
            VAL_CUOTA_REF REAL
        )');
    }

    private function seedLegacyData(): void
    {
        DB::connection('legacy')->table('PLANES')->insert([
            [
                'ID' => 1,
                'NOMBRE' => 'Plan Familiar',
                'CANT_SOCIOS' => 0,
                'CANT_CUOTAS' => 0,
                'CODIGO' => 'P1',
                'FECHA' => '2024-01-01',
                'ESTADO' => 2,
                'OBS1' => 'Observación 1',
                'ANIO_INICIO' => 2024,
                'DIA_VTO' => 10,
                'MES_INICIO' => 2,
            ],
            [
                'ID' => 2,
                'NOMBRE' => 'Plan Joven',
                'CANT_SOCIOS' => 0,
                'CANT_CUOTAS' => 0,
                'CODIGO' => 'P2',
                'FECHA' => '2024-03-01',
                'ESTADO' => 1,
                'OBS1' => null,
                'ANIO_INICIO' => 2024,
                'DIA_VTO' => 5,
                'MES_INICIO' => 4,
            ],
        ]);

        DB::connection('legacy')->table('MODELOS')->insert([
            [
                'ID' => 10,
                'CODIGO' => 'M-A',
                'NOMBRE' => 'Modelo A',
                'OBS1' => null,
                'AMBIENTES' => 3,
                'PISOS' => 1,
                'SUPERFICIE' => 64.5,
                'VALOR_POR_METRO' => 0,
                'ID_PLAN' => 1,
                'VALOR_CUOTA' => 12345.67,
                'ESTADO' => 2,
                'FECHA' => '2024-01-01',
                'ABREVIA' => 'A',
                'VALOR_SEGURO' => 0,
            ],
        ]);

        DB::connection('legacy')->table('SOCIOS')->insert([
            [
                'ID' => 1,
                'CODIGO' => 'C1',
                'NOMBRE' => 'Ana Torres',
                'DNI' => '30111222',
                'ESTADO' => 2,
                'SIS_FECHA_ALTA' => '2024-03-10 00:00:00',
                'TELEFONO1' => '123',
                'EMAIL1' => 'ana@example.test',
                'DOMICILIO' => 'Av. 1',
            ],
        ]);

        DB::connection('legacy')->table('INSCRIPCIONES')->insert([
            [
                'ID' => 100,
                'ID_PLAN' => 1,
                'ID_MODELO' => 10,
                'ID_SOCIO' => 1,
                'FECHA' => '2025-01-12',
                'ESTADO' => 2,
            ],
        ]);

        DB::connection('legacy')->table('CUOTAS')->insert([
            [
                'ID' => 500,
                'ID_INSCRIPCION' => 100,
                'VAL_CUOTA_REF' => 1000,
            ],
        ]);
    }
}
