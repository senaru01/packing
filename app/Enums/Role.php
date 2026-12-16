<?php

namespace App\Enums;

/**
 * Hak akses:
 * - Super Admin : semua menu (Packing, Report, Master Part, User)
 * - Admin       : Packing, Report, Master Part (+ buka kunci abnormal)
 * - Operator    : Packing saja
 */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Operator = 'operator';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Operator => 'Operator',
        };
    }

    public function canViewReport(): bool
    {
        return $this !== self::Operator;
    }

    public function canManageParts(): bool
    {
        return $this !== self::Operator;
    }

    public function canManageUsers(): bool
    {
        return $this === self::SuperAdmin;
    }

    /**
     * Admin & Super Admin boleh membuka kunci abnormal (wajib punya PIN).
     */
    public function canUnlock(): bool
    {
        return $this !== self::Operator;
    }
}
