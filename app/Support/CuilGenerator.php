<?php

namespace App\Support;

use InvalidArgumentException;

final class CuilGenerator
{
    public static function generateForBirthSex(string $dni, string $birthSex): string
    {
        $digits = preg_replace('/\D/', '', $dni) ?? '';
        $digits = str_pad($digits, 8, '0', STR_PAD_LEFT);

        if (strlen($digits) !== 8) {
            throw new InvalidArgumentException('El DNI debe tener 7 u 8 dígitos.');
        }

        if (! in_array($birthSex, ['F', 'M'], true)) {
            throw new InvalidArgumentException('El sexo de nacimiento no es válido.');
        }

        $prefix = $birthSex === 'F' ? '27' : '20';
        $base = $prefix.$digits;
        $weights = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $sum = 0;

        foreach (str_split($base) as $index => $digit) {
            $sum += (int) $digit * $weights[$index];
        }

        $checkDigit = 11 - ($sum % 11);
        if ($checkDigit === 10) {
            $prefix = '23';
            $checkDigit = $birthSex === 'F' ? 4 : 9;
        } elseif ($checkDigit === 11) {
            $checkDigit = 0;
        }

        return sprintf('%s-%s-%d', $prefix, $digits, $checkDigit);
    }
}
