<?php

namespace Tests\Unit;

use App\Support\CuilGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CuilGeneratorTest extends TestCase
{
    #[DataProvider('cuilCases')]
    public function test_generates_legacy_cuil_and_handles_prefix_23(string $dni, string $birthSex, string $expected): void
    {
        $this->assertSame($expected, CuilGenerator::generateForBirthSex($dni, $birthSex));
    }

    /** @return array<string, array{string, string, string}> */
    public static function cuilCases(): array
    {
        return [
            'female standard prefix' => ['33123456', 'F', '27-33123456-2'],
            'female exceptional prefix 23' => ['10000002', 'F', '23-10000002-4'],
            'male standard prefix' => ['30111222', 'M', '20-30111222-0'],
        ];
    }
}
