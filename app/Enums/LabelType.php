<?php

namespace App\Enums;

/**
 * Jenis label yang dicetak aplikasi.
 */
enum LabelType: string
{
    case Box = 'box';
    case Child = 'child';
    case Confirmation = 'confirmation';

    public function label(): string
    {
        return match ($this) {
            self::Box => 'Label Box',
            self::Child => 'Label Anakan',
            self::Confirmation => 'Label Selesai Konfirmasi',
        };
    }

    public function cssClass(): string
    {
        return match ($this) {
            self::Box => 'status-ok',
            self::Child => 'status-duplicate',
            self::Confirmation => 'status-unregistered',
        };
    }
}
