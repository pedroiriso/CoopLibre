<?php

namespace Tests\Feature;

use Tests\TestCase;

class ModulePreviewControllerTest extends TestCase
{
    public function test_known_module_renders_its_navigable_preview(): void
    {
        $this->withoutVite();

        $response = $this->get(route('modules.show', 'contabilidad'));

        $response->assertOk();
        $response->assertSee('Contabilidad');
        $response->assertSee('Plan de cuentas');
        $response->assertSee('Sumas y saldos');
        $response->assertSee('Próxima etapa');
    }

    public function test_unknown_module_returns_not_found(): void
    {
        $this->get('/modulos/desconocido')->assertNotFound();
    }
}
