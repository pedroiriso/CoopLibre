<?php

namespace App\Support;

final class LegacyStateLabel
{
    public static function socio(mixed $state): string
    {
        return match (self::integer($state)) {
            0 => 'Deshabilitado',
            1 => 'Habilitado',
            default => self::unknown($state),
        };
    }

    public static function plan(mixed $state): string
    {
        return match (self::integer($state)) {
            0 => 'Deshabilitado',
            1 => 'Habilitado',
            default => self::unknown($state),
        };
    }

    public static function modelo(mixed $state): string
    {
        return match (self::integer($state)) {
            0 => 'Deshabilitado',
            1 => 'Habilitado',
            default => self::unknown($state),
        };
    }

    public static function inscripcion(mixed $state): string
    {
        return match (self::integer($state)) {
            0 => 'Cerrada',
            1 => 'Activa',
            2 => 'Suspendida',
            3 => 'En venta',
            default => self::unknown($state),
        };
    }

    public static function cuota(mixed $state): string
    {
        $value = self::integer($state);

        return $value === null ? 'Sin estado' : "Estado operativo {$value}";
    }

    private static function integer(mixed $state): ?int
    {
        return filter_var($state, FILTER_VALIDATE_INT) === false ? null : (int) $state;
    }

    private static function unknown(mixed $state): string
    {
        $value = self::integer($state);

        return $value === null ? 'Sin estado' : "Estado desconocido ({$value})";
    }
}
