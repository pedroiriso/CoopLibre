<?php

namespace Tests\Unit;

use App\Support\LegacyStateLabel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LegacyStateLabelTest extends TestCase
{
    #[DataProvider('confirmedLabels')]
    public function test_it_translates_confirmed_legacy_states(string $domain, int $state, string $label): void
    {
        $this->assertSame($label, LegacyStateLabel::{$domain}($state));
    }

    public static function confirmedLabels(): array
    {
        return [
            ['socio', 0, 'Deshabilitado'],
            ['socio', 1, 'Habilitado'],
            ['plan', 0, 'Deshabilitado'],
            ['plan', 1, 'Habilitado'],
            ['modelo', 0, 'Deshabilitado'],
            ['modelo', 1, 'Habilitado'],
            ['inscripcion', 0, 'Cerrada'],
            ['inscripcion', 1, 'Activa'],
            ['inscripcion', 2, 'Suspendida'],
            ['inscripcion', 3, 'En venta'],
        ];
    }

    public function test_it_does_not_invent_installment_semantics(): void
    {
        $this->assertSame('Estado operativo 1', LegacyStateLabel::cuota(1));
        $this->assertSame('Estado operativo 2', LegacyStateLabel::cuota(2));
    }
}
