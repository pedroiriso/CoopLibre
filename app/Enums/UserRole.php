<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrator = 'administrator';
    case Treasury = 'treasury';
    case MemberService = 'member_service';
    case Auditor = 'auditor';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administración',
            self::Treasury => 'Tesorería',
            self::MemberService => 'Atención a asociados',
            self::Auditor => 'Auditoría',
        };
    }

    /** @return array<int, string> */
    public function permissions(): array
    {
        return match ($this) {
            self::Administrator => ['demo.view', 'members.manage', 'payments.manage', 'users.manage', 'audit.view'],
            self::Treasury => ['demo.view', 'payments.manage', 'audit.view'],
            self::MemberService => ['demo.view', 'members.manage'],
            self::Auditor => ['demo.view', 'audit.view'],
        };
    }
}
