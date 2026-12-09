<?php

namespace App\Auth;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LegacyAccessResolver
{
    public function allows(int $legacyUserId, string $permission): bool
    {
        if ($permission === 'demo.view') {
            return $this->isActiveUser($legacyUserId);
        }

        $permissionMap = config('cooplibre.legacy_permissions', []);
        $actionNames = $permissionMap[$permission] ?? [];
        if ($actionNames === [] || ! $this->hasAccessTables()) {
            return false;
        }

        return DB::table('USUARIOS_GRUPOS as ug')
            ->join('GRUPOS as g', 'g.ID', '=', 'ug.ID_GRUPO')
            ->join('GRUPOS_ACCIONES as ga', 'ga.ID_GRUPO', '=', 'g.ID')
            ->join('ACCIONES as a', 'a.ID', '=', 'ga.ID_ACCION')
            ->where('ug.ID_USUARIO', $legacyUserId)
            ->where('ug.ESTADO', 1)
            ->where('g.ESTADO', 1)
            ->where('ga.ESTADO', 1)
            ->where('a.ESTADO', 1)
            ->whereIn('a.NOMBRE', $actionNames)
            ->exists();
    }

    /** @return array{groups: array<int, string>, actions: array<int, string>} */
    public function snapshot(int $legacyUserId): array
    {
        if (! $this->hasAccessTables()) {
            return ['groups' => [], 'actions' => []];
        }

        $groups = DB::table('USUARIOS_GRUPOS as ug')
            ->join('GRUPOS as g', 'g.ID', '=', 'ug.ID_GRUPO')
            ->where('ug.ID_USUARIO', $legacyUserId)
            ->where('ug.ESTADO', 1)
            ->where('g.ESTADO', 1)
            ->orderBy('g.ID')
            ->pluck('g.NOMBRE')
            ->map(fn (mixed $name): string => trim((string) $name))
            ->all();

        $actions = DB::table('USUARIOS_GRUPOS as ug')
            ->join('GRUPOS_ACCIONES as ga', 'ga.ID_GRUPO', '=', 'ug.ID_GRUPO')
            ->join('ACCIONES as a', 'a.ID', '=', 'ga.ID_ACCION')
            ->where('ug.ID_USUARIO', $legacyUserId)
            ->where('ug.ESTADO', 1)
            ->where('ga.ESTADO', 1)
            ->where('a.ESTADO', 1)
            ->distinct()
            ->orderBy('a.NOMBRE')
            ->pluck('a.NOMBRE')
            ->map(fn (mixed $name): string => trim((string) $name))
            ->all();

        return ['groups' => $groups, 'actions' => $actions];
    }

    private function isActiveUser(int $legacyUserId): bool
    {
        return Schema::hasTable('USUARIOS') && DB::table('USUARIOS')
            ->where('ID', $legacyUserId)
            ->where('ESTADO', 1)
            ->exists();
    }

    private function hasAccessTables(): bool
    {
        return Schema::hasTable('USUARIOS_GRUPOS')
            && Schema::hasTable('GRUPOS')
            && Schema::hasTable('GRUPOS_ACCIONES')
            && Schema::hasTable('ACCIONES');
    }
}
