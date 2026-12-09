<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SociosPrototypeTest extends TestCase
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

    public function test_dashboard_is_accessible_and_shows_metrics(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Prototipo sólo lectura');
        $response->assertSee('Socios');
        $response->assertSee('Inscripciones');
        $response->assertSee('Cuotas');
    }

    public function test_socios_index_supports_search_and_lists_rows(): void
    {
        $response = $this->get(route('socios.index', ['nombre' => 'Ana']));

        $response->assertOk();
        $response->assertSee('Ana Torres');
        $response->assertDontSee('Bruno Ruiz');
    }

    public function test_can_create_a_member_with_validated_basic_data(): void
    {
        $response = $this->post(route('socios.store'), [
            'codigo' => 'C99', 'nombre' => 'Nueva Persona', 'dni' => '33123456', 'sexo_nacimiento' => 'F',
            'fecha' => '2026-12-04', 'telefono' => '2215550000', 'email' => 'nueva@example.test',
            'domicilio' => 'Calle 10', 'cp' => '1900', 'id_localidad' => 10,
            'id_provincia' => 20, 'id_regimen' => 30, 'id_prioridad' => 40,
            'observaciones' => 'Alta desde la web',
        ]);

        $member = DB::connection('legacy')->table('SOCIOS')->where('DNI', '33123456')->first();
        $this->assertNotNull($member);
        $response->assertRedirect(route('socios.show', $member->ID));
        $this->assertSame(1, (int) $member->ESTADO);
        $this->assertSame('Nueva Persona', $member->NOMBRE);
        $this->assertSame('27-33123456-2', $member->CUIL);
    }

    public function test_can_update_a_member_without_changing_its_state(): void
    {
        $response = $this->put(route('socios.update', 1), [
            'codigo' => 'C1', 'nombre' => 'Ana Torres Editada', 'dni' => '30111222', 'sexo_nacimiento' => 'F',
            'telefono' => '999', 'id_prioridad' => 40,
        ]);

        $response->assertRedirect(route('socios.show', 1));
        $member = DB::connection('legacy')->table('SOCIOS')->where('ID', 1)->first();
        $this->assertSame('Ana Torres Editada', $member->NOMBRE);
        $this->assertSame(1, (int) $member->ESTADO);
        $this->assertNotNull($member->SIS_FECHA_MOD);
    }

    public function test_editing_keeps_an_unchanged_legacy_duplicate_dni(): void
    {
        DB::connection('legacy')->table('SOCIOS')->insert([
            'ID' => 4,
            'CODIGO' => 'HIST',
            'NOMBRE' => 'Duplicado histórico',
            'DNI' => '30111222',
            'ESTADO' => 1,
            'ID_PRIORIDAD' => 40,
        ]);

        $this->put(route('socios.update', 1), [
            'codigo' => 'C1',
            'nombre' => 'Ana Torres corregida',
            'dni' => '30111222',
            'sexo_nacimiento' => 'F',
            'id_prioridad' => 40,
        ])->assertRedirect(route('socios.show', 1))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame('Ana Torres corregida', DB::connection('legacy')->table('SOCIOS')->where('ID', 1)->value('NOMBRE'));
    }

    public function test_editing_rejects_a_dni_that_belongs_to_another_member(): void
    {
        $this->put(route('socios.update', 1), [
            'codigo' => 'C1',
            'nombre' => 'Ana Torres',
            'dni' => '27777111',
            'sexo_nacimiento' => 'F',
            'id_prioridad' => 40,
        ])->assertSessionHasErrorsIn('default', ['dni' => 'Ya existe un socio registrado con ese DNI.']);
    }

    public function test_member_form_rejects_duplicate_dni_and_missing_required_fields(): void
    {
        $this->post(route('socios.store'), [
            'codigo' => 'C99', 'nombre' => '', 'dni' => '30111222', 'id_prioridad' => '',
        ])->assertSessionHasErrors(['nombre', 'dni', 'sexo_nacimiento', 'id_prioridad']);

        $this->post(route('socios.store'), [
            'codigo' => 'C100', 'nombre' => 'Duplicado', 'dni' => '30111222',
            'sexo_nacimiento' => 'F', 'id_prioridad' => 40,
        ])->assertSessionHasErrors(['dni'])
            ->assertSessionHasErrorsIn('default', ['dni' => 'Ya existe un socio registrado con ese DNI.']);

        $this->assertSame(3, DB::connection('legacy')->table('SOCIOS')->count());
    }

    public function test_socios_index_supports_optional_filter_by_plan_without_duplicates(): void
    {
        $response = $this->get(route('socios.index', ['plan' => 100]));

        $response->assertOk();
        $response->assertSee('Ana Torres');
        $response->assertDontSee('Bruno Ruiz');
    }

    public function test_socios_index_filters_by_dni_and_enrollment(): void
    {
        $this->get(route('socios.index', ['dni' => '30111222']))
            ->assertOk()
            ->assertSee('Ana Torres')
            ->assertDontSee('Carla Díaz');

        $this->get(route('socios.index', ['inscripcion' => 10]))
            ->assertOk()
            ->assertSee('Ana Torres')
            ->assertDontSee('Carla Díaz');
    }

    public function test_socios_index_can_show_disabled_members(): void
    {
        $this->get(route('socios.index'))
            ->assertOk()
            ->assertDontSee('Bruno Ruiz');

        $this->get(route('socios.index', ['estado' => 'borrados']))
            ->assertOk()
            ->assertSee('Bruno Ruiz')
            ->assertDontSee('Ana Torres');
    }

    public function test_socios_index_can_filter_members_without_enrollments(): void
    {
        $response = $this->get(route('socios.index', [
            'sin_inscripcion' => 1,
            'estado' => 'borrados',
            'plan' => 100,
        ]));

        $response->assertOk();
        $response->assertSee('Carla Díaz');
        $response->assertDontSee('Ana Torres');
        $response->assertDontSee('Bruno Ruiz');
        $this->assertTrue($response->viewData('withoutEnrollment'));
        $this->assertSame('activos', $response->viewData('status'));
        $this->assertNull($response->viewData('selectedPlan'));
    }

    public function test_socios_index_paginates_20_per_page(): void
    {
        for ($i = 4; $i <= 26; $i++) {
            DB::connection('legacy')->table('SOCIOS')->insert([
                'ID' => $i,
                'CODIGO' => 'C'.$i,
                'NOMBRE' => 'Socio '.$i,
                'DNI' => (string) (20000000 + $i),
                'ESTADO' => 1,
                'SIS_FECHA_ALTA' => '2026-01-01 00:00:00',
                'TELEFONO1' => '111',
                'EMAIL1' => 'socio'.$i.'@example.test',
                'DOMICILIO' => 'Calle '.$i,
            ]);
        }

        $response = $this->get(route('socios.index'));

        $response->assertOk();
        $this->assertCount(20, $response->viewData('socios')->items());
        $this->assertSame(25, $response->viewData('socios')->total());
    }

    public function test_socio_show_displays_inscripciones_with_cuotas_summary(): void
    {
        $response = $this->get(route('socios.show', 1));

        $response->assertOk();
        $response->assertSee('Ana Torres');
        $response->assertSee('Inscripciones y resumen de cuotas');
        $response->assertSee('Plan');
        $response->assertSee('Modelo');
        $response->assertSee('P1');
        $response->assertSee('Plan Familiar');
        $response->assertSee('M-A');
        $response->assertSee('Modelo A');
        $response->assertSee('2');
    }

    public function test_socio_show_resolves_extended_profile_catalogs_and_dates(): void
    {
        $response = $this->get(route('socios.show', 1));

        $response->assertOk();
        foreach ([
            'Habilitado',
            'La Plata',
            'Buenos Aires',
            'Relación de dependencia',
            'Alta',
            '1900',
            'ana.institucion@example.test',
            'Documentación verificada',
            '15/02/2024',
            '31/12/2026',
            '30/06/2027',
        ] as $text) {
            $response->assertSee($text);
        }
    }

    public function test_socio_show_tolerates_empty_or_invalid_legacy_dates(): void
    {
        DB::connection('legacy')->table('SOCIOS')->where('ID', 1)->update([
            'FECHA' => '',
            'VTO_DOC' => 'fecha-invalida',
            'VTO_CONST' => null,
        ]);

        $response = $this->get(route('socios.show', 1));

        $response->assertOk();
        $this->assertSame('—', $response->viewData('socio')->fec_socio);
        $this->assertSame('—', $response->viewData('socio')->fec_vto_documentacion);
        $this->assertSame('—', $response->viewData('socio')->fec_vto_constancia);
    }

    public function test_socio_show_returns_404_when_missing(): void
    {
        $this->get(route('socios.show', 99999))->assertNotFound();
    }

    public function test_socio_zero_returns_404_and_is_not_listed(): void
    {
        DB::connection('legacy')->table('SOCIOS')->insert([
            'ID' => 0, 'CODIGO' => 'C0', 'NOMBRE' => 'Centinela Socio', 'DNI' => '0', 'ESTADO' => 0,
        ]);

        $this->get(route('socios.show', 0))->assertNotFound();
        $this->get(route('socios.index'))->assertOk()->assertDontSee('Centinela Socio');
    }

    public function test_socio_show_lists_all_inscripciones_with_labels_links_and_order(): void
    {
        $db = DB::connection('legacy');
        $db->table('INSCRIPCIONES')->insert([
            ['ID' => 0, 'ID_PLAN' => 0, 'ID_MODELO' => 0, 'ID_SOCIO' => 1, 'FECHA' => '2025-01-01', 'ESTADO' => 1],
            ['ID' => 20, 'ID_PLAN' => 100, 'ID_MODELO' => 0, 'ID_SOCIO' => 1, 'FECHA' => '2025-03-01', 'ESTADO' => 1],
            ['ID' => 21, 'ID_PLAN' => 0, 'ID_MODELO' => 0, 'ID_SOCIO' => 1, 'FECHA' => '2025-03-02', 'ESTADO' => 1],
            ['ID' => 22, 'ID_PLAN' => 100, 'ID_MODELO' => 0, 'ID_SOCIO' => 1, 'FECHA' => '2025-03-03', 'ESTADO' => 0],
            ['ID' => 23, 'ID_PLAN' => 100, 'ID_MODELO' => 0, 'ID_SOCIO' => 1, 'FECHA' => '2025-03-04', 'ESTADO' => 3],
            ['ID' => 24, 'ID_PLAN' => 100, 'ID_MODELO' => 0, 'ID_SOCIO' => 1, 'FECHA' => '2025-03-05', 'ESTADO' => 9],
        ]);

        $response = $this->get(route('socios.show', 1));

        $response->assertOk();
        foreach (['Activa', 'Suspendida', 'En venta', 'Cerrada', 'Estado desconocido (9)', 'Sin plan', 'Sin modelo'] as $text) {
            $response->assertSee($text);
        }
        foreach ([10, 11, 20, 21, 22, 23, 24] as $id) {
            $response->assertSee(route('inscripciones.show', $id), false);
        }
        $response->assertSee(route('planes.show', 100), false);
        $response->assertDontSee(route('inscripciones.show', 0), false);
        $this->assertSame(
            [21, 20, 11, 10, 23, 22, 24],
            $response->viewData('inscripciones')->pluck('id_inscripcion')->map(fn ($id) => (int) $id)->all()
        );
    }

    public function test_socio_without_inscripciones_shows_empty_state(): void
    {
        $this->get(route('socios.show', 3))
            ->assertOk()
            ->assertSee('Este socio no tiene inscripciones vinculadas.');
    }

    public function test_socio_show_lists_active_family_members_with_relationship_type(): void
    {
        $response = $this->get(route('socios.show', 1));

        $response->assertOk();
        $response->assertSee('Familiares');
        $response->assertSee('Lucía Torres');
        $response->assertSee('Hija');
        $response->assertSee('15/06/2012');
        $response->assertDontSee('Familiar dado de baja');
        $this->assertCount(1, $response->viewData('familiares'));
    }

    public function test_socio_without_active_family_members_shows_empty_state(): void
    {
        $this->get(route('socios.show', 3))
            ->assertOk()
            ->assertSee('Este socio no tiene familiares activos vinculados.');
    }

    private function createLegacySchema(): void
    {
        DB::connection('legacy')->statement('CREATE TABLE SOCIOS (
            ID INTEGER PRIMARY KEY,
            CODIGO TEXT,
            NOMBRE TEXT,
            DNI TEXT,
            CUIL_PREFIJO TEXT,
            CUIL TEXT,
            SEXO_NACIMIENTO TEXT,
            ESTADO INTEGER,
            SIS_FECHA_ALTA TEXT,
            SIS_FECHA_MOD TEXT,
            ID_USUARIO INTEGER,
            TELEFONO1 TEXT,
            EMAIL1 TEXT,
            DOMICILIO TEXT,
            CP TEXT,
            OBS1 TEXT,
            FECHA TEXT,
            VTO_DOC TEXT,
            VTO_CONST TEXT,
            EMAIL_INST TEXT,
            ID_LOC INTEGER,
            ID_PCIA INTEGER,
            ID_REGIMEN INTEGER,
            ID_PRIORIDAD INTEGER
        )');

        DB::connection('legacy')->statement('CREATE TABLE LOC (ID INTEGER PRIMARY KEY, NOMBRE TEXT)');
        DB::connection('legacy')->statement('CREATE TABLE PCIA (ID INTEGER PRIMARY KEY, NOMBRE TEXT)');
        DB::connection('legacy')->statement('CREATE TABLE REGIMENES (ID INTEGER PRIMARY KEY, NOMBRE TEXT)');
        DB::connection('legacy')->statement('CREATE TABLE T_PRIORIDADES (ID INTEGER PRIMARY KEY, NOMBRE TEXT)');

        DB::connection('legacy')->statement('CREATE TABLE INSCRIPCIONES (
            ID INTEGER PRIMARY KEY,
            ID_PLAN INTEGER,
            ID_MODELO INTEGER,
            ID_SOCIO INTEGER,
            FECHA TEXT,
            ESTADO INTEGER
        )');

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

        DB::connection('legacy')->statement('CREATE TABLE CUOTAS (
            ID INTEGER PRIMARY KEY,
            ID_INSCRIPCION INTEGER,
            VAL_CUOTA_REF REAL
        )');

        DB::connection('legacy')->statement('CREATE TABLE T_FAMILIAR (
            ID INTEGER PRIMARY KEY,
            NOMBRE TEXT
        )');

        DB::connection('legacy')->statement('CREATE TABLE SOCIOS_FAMILIARES (
            ID INTEGER PRIMARY KEY,
            ESTADO INTEGER,
            NOMBRE TEXT,
            DNI TEXT,
            OBS1 TEXT,
            FECHA_NAC TEXT,
            ID_SOCIO INTEGER,
            T_FAMILIAR INTEGER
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
                'ESTADO' => 1,
                'SIS_FECHA_ALTA' => '2024-03-10 00:00:00',
                'TELEFONO1' => '123',
                'EMAIL1' => 'ana@example.test',
                'DOMICILIO' => 'Av. 1',
                'CP' => '1900',
                'OBS1' => 'Documentación verificada',
                'FECHA' => '2024-02-15',
                'VTO_DOC' => '2026-12-31',
                'VTO_CONST' => '2027-06-30',
                'EMAIL_INST' => 'ana.institucion@example.test',
                'ID_LOC' => 10,
                'ID_PCIA' => 20,
                'ID_REGIMEN' => 30,
                'ID_PRIORIDAD' => 40,
            ],
            [
                'ID' => 2,
                'CODIGO' => 'C2',
                'NOMBRE' => 'Bruno Ruiz',
                'DNI' => '28999111',
                'ESTADO' => 0,
                'SIS_FECHA_ALTA' => '2024-05-11 00:00:00',
                'TELEFONO1' => '456',
                'EMAIL1' => 'bruno@example.test',
                'DOMICILIO' => 'Av. 2',
                'CP' => null,
                'OBS1' => null,
                'FECHA' => null,
                'VTO_DOC' => null,
                'VTO_CONST' => null,
                'EMAIL_INST' => null,
                'ID_LOC' => null,
                'ID_PCIA' => null,
                'ID_REGIMEN' => null,
                'ID_PRIORIDAD' => null,
            ],
            [
                'ID' => 3,
                'CODIGO' => 'C3',
                'NOMBRE' => 'Carla Díaz',
                'DNI' => '27777111',
                'ESTADO' => 1,
                'SIS_FECHA_ALTA' => '2024-06-02 00:00:00',
                'TELEFONO1' => '789',
                'EMAIL1' => 'carla@example.test',
                'DOMICILIO' => 'Av. 3',
                'CP' => null,
                'OBS1' => null,
                'FECHA' => null,
                'VTO_DOC' => null,
                'VTO_CONST' => null,
                'EMAIL_INST' => null,
                'ID_LOC' => null,
                'ID_PCIA' => null,
                'ID_REGIMEN' => null,
                'ID_PRIORIDAD' => null,
            ],
        ]);

        DB::connection('legacy')->table('LOC')->insert(['ID' => 10, 'NOMBRE' => 'La Plata']);
        DB::connection('legacy')->table('PCIA')->insert(['ID' => 20, 'NOMBRE' => 'Buenos Aires']);
        DB::connection('legacy')->table('REGIMENES')->insert(['ID' => 30, 'NOMBRE' => 'Relación de dependencia']);
        DB::connection('legacy')->table('T_PRIORIDADES')->insert(['ID' => 40, 'NOMBRE' => 'Alta']);

        DB::connection('legacy')->table('INSCRIPCIONES')->insert([
            [
                'ID' => 10,
                'ID_PLAN' => 100,
                'ID_MODELO' => 1000,
                'ID_SOCIO' => 1,
                'FECHA' => '2025-01-12',
                'ESTADO' => 2,
            ],
            [
                'ID' => 11,
                'ID_PLAN' => 100,
                'ID_MODELO' => null,
                'ID_SOCIO' => 1,
                'FECHA' => '2025-02-15',
                'ESTADO' => 2,
            ],
        ]);

        DB::connection('legacy')->table('PLANES')->insert([
            [
                'ID' => 100,
                'NOMBRE' => 'Plan Familiar',
                'CANT_SOCIOS' => 0,
                'CANT_CUOTAS' => 0,
                'CODIGO' => 'P1',
                'FECHA' => '2024-01-01',
                'ESTADO' => 2,
                'OBS1' => null,
                'ANIO_INICIO' => 2024,
                'DIA_VTO' => 10,
                'MES_INICIO' => 2,
            ],
        ]);

        DB::connection('legacy')->table('MODELOS')->insert([
            [
                'ID' => 1000,
                'CODIGO' => 'M-A',
                'NOMBRE' => 'Modelo A',
                'OBS1' => null,
                'AMBIENTES' => 3,
                'PISOS' => 1,
                'SUPERFICIE' => 64.5,
                'VALOR_POR_METRO' => 0,
                'ID_PLAN' => 100,
                'VALOR_CUOTA' => 12345.67,
                'ESTADO' => 2,
                'FECHA' => '2024-01-01',
                'ABREVIA' => 'A',
                'VALOR_SEGURO' => 0,
            ],
        ]);

        DB::connection('legacy')->table('CUOTAS')->insert([
            [
                'ID' => 100,
                'ID_INSCRIPCION' => 10,
                'VAL_CUOTA_REF' => 1000,
            ],
            [
                'ID' => 101,
                'ID_INSCRIPCION' => 10,
                'VAL_CUOTA_REF' => 500,
            ],
            [
                'ID' => 102,
                'ID_INSCRIPCION' => 11,
                'VAL_CUOTA_REF' => 700,
            ],
        ]);

        DB::connection('legacy')->table('T_FAMILIAR')->insert([
            ['ID' => 1, 'NOMBRE' => 'Hija'],
            ['ID' => 2, 'NOMBRE' => 'Cónyuge'],
        ]);

        DB::connection('legacy')->table('SOCIOS_FAMILIARES')->insert([
            [
                'ID' => 1,
                'ESTADO' => 1,
                'NOMBRE' => 'Lucía Torres',
                'DNI' => '50111222',
                'OBS1' => 'Estudiante',
                'FECHA_NAC' => '2012-06-15',
                'ID_SOCIO' => 1,
                'T_FAMILIAR' => 1,
            ],
            [
                'ID' => 2,
                'ESTADO' => 0,
                'NOMBRE' => 'Familiar dado de baja',
                'DNI' => '40111222',
                'OBS1' => null,
                'FECHA_NAC' => '2000-01-01',
                'ID_SOCIO' => 1,
                'T_FAMILIAR' => 2,
            ],
        ]);
    }
}
