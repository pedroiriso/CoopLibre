<?php

namespace App\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class LegacyAuthenticator
{
    public function attempt(string $username, string $password): ?User
    {
        if (! Schema::hasTable('USUARIOS')) {
            return null;
        }

        $legacy = DB::table('USUARIOS')
            ->where('USUARIO', $username)
            ->where('ESTADO', 1)
            ->first();

        if ($legacy === null || ! $this->matchesLegacyMd5($password, (string) $legacy->CLAVE)) {
            return null;
        }

        return User::query()->updateOrCreate(
            ['legacy_user_id' => (int) $legacy->ID],
            [
                'name' => trim((string) ($legacy->NOMBRE ?: $legacy->USUARIO)),
                'username' => trim((string) $legacy->USUARIO),
                'email' => $this->email($legacy),
                'password' => Hash::make($password),
                'role' => UserRole::Auditor,
                'is_demo' => false,
            ],
        );
    }

    private function matchesLegacyMd5(string $password, string $storedHash): bool
    {
        $storedHash = strtolower(trim($storedHash));

        return preg_match('/^[a-f0-9]{32}$/', $storedHash) === 1
            && hash_equals($storedHash, md5($password));
    }

    private function email(object $legacy): string
    {
        $email = trim((string) ($legacy->EMAIL1 ?? ''));

        return filter_var($email, FILTER_VALIDATE_EMAIL)
            ? $email
            : 'legacy-'.(int) $legacy->ID.'@local.invalid';
    }
}
