<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthenticationAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_the_single_synthetic_account_can_log_in_and_authorize_demo_actions(): void
    {
        $this->seed();

        $this->post(route('login.store'), ['username' => 'demo', 'password' => 'cooplibre-demo'])
            ->assertRedirect(route('demo.workflow'));

        $this->assertAuthenticated();
        $this->post(route('demo.actions.payment'))
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertDatabaseHas('audit_events', ['event_name' => 'demo.payment.authorized']);
    }

    public function test_a_role_without_a_permission_receives_a_descriptive_forbidden_response(): void
    {
        $user = User::factory()->create(['role' => UserRole::Auditor, 'is_demo' => true]);

        $this->actingAs($user)
            ->post(route('demo.actions.payment'))
            ->assertForbidden();
    }

    public function test_an_active_legacy_user_is_migrated_to_modern_hashing_and_keeps_database_permissions(): void
    {
        $this->createLegacyAccessTables();

        \DB::table('USUARIOS')->insert([
            'ID' => 42,
            'NOMBRE' => 'Usuario Migrado',
            'USUARIO' => 'operador',
            'CLAVE' => md5('clave-prueba'),
            'EMAIL1' => '',
            'ESTADO' => 1,
        ]);
        \DB::table('GRUPOS')->insert(['ID' => 7, 'NOMBRE' => 'Caja', 'ESTADO' => 1]);
        \DB::table('ACCIONES')->insert(['ID' => 9, 'NOMBRE' => 'Funciones Básicas', 'ESTADO' => 1]);
        \DB::table('USUARIOS_GRUPOS')->insert(['ID_USUARIO' => 42, 'ID_GRUPO' => 7, 'ESTADO' => 1]);
        \DB::table('GRUPOS_ACCIONES')->insert(['ID_GRUPO' => 7, 'ID_ACCION' => 9, 'ESTADO' => 1]);

        $this->post(route('login.store'), ['username' => 'operador', 'password' => 'clave-prueba'])
            ->assertRedirect(route('demo.workflow'));

        $user = User::query()->where('legacy_user_id', 42)->firstOrFail();
        $this->assertTrue(Hash::check('clave-prueba', $user->password));
        $this->assertTrue($user->hasPermission('payments.manage'));
        $this->assertFalse($user->hasPermission('users.manage'));
    }

    private function createLegacyAccessTables(): void
    {
        Schema::create('USUARIOS', function (Blueprint $table): void {
            $table->integer('ID')->primary();
            $table->string('NOMBRE')->nullable();
            $table->string('USUARIO');
            $table->string('CLAVE');
            $table->string('EMAIL1')->nullable();
            $table->integer('ESTADO');
        });
        Schema::create('GRUPOS', function (Blueprint $table): void {
            $table->integer('ID')->primary();
            $table->string('NOMBRE');
            $table->integer('ESTADO');
        });
        Schema::create('ACCIONES', function (Blueprint $table): void {
            $table->integer('ID')->primary();
            $table->string('NOMBRE');
            $table->integer('ESTADO');
        });
        Schema::create('USUARIOS_GRUPOS', function (Blueprint $table): void {
            $table->integer('ID_USUARIO');
            $table->integer('ID_GRUPO');
            $table->integer('ESTADO');
        });
        Schema::create('GRUPOS_ACCIONES', function (Blueprint $table): void {
            $table->integer('ID_GRUPO');
            $table->integer('ID_ACCION');
            $table->integer('ESTADO');
        });
    }
}
