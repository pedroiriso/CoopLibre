<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyntheticDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_demo_can_be_seeded_and_opened_without_legacy_data(): void
    {
        $this->seed();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Datos 100% sintéticos')
            ->assertSee('Recorrido demo');

        $this->get(route('demo.workflow'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'username' => 'demo',
            'password' => 'cooplibre-demo',
        ])->assertRedirect(route('demo.workflow'));

        $this->get(route('demo.workflow'))
            ->assertOk()
            ->assertSee('Del asociado al recibo')
            ->assertSee('Marina Ejemplo')
            ->assertSee('Plan Horizonte')
            ->assertSee('0001-00000101')
            ->assertSee('payment.registered');
    }

    public function test_compatibility_routes_explain_why_they_are_unavailable(): void
    {
        $this->seed();

        $this->get(route('socios.index'))
            ->assertRedirect(route('demo.workflow'))
            ->assertSessionHas('status');
    }
}
