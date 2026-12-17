<?php

namespace App\Enums;

enum ScanStatus: string
{
    case Ok = 'ok';
    case Mismatch = 'mismatch';
    case Unregistered = 'unregistered';
    case Duplicate = 'duplicate';

    public function label(): string
    {
        return match ($this) {
            self::Ok => 'OK',
            self::Mismatch => 'E-Kanban & Label Berbeda',
            self::Unregistered => 'Part Belum Terdaftar',
            self::Duplicate => 'Scan Ganda (Kanban / Label Internal)',
        };
    }

    /**
     * Status yang membuat stasiun terkunci sampai leader membuka.
     */
    public function locksStation(): bool
    {
        return $this === self::Mismatch;
    }
}
