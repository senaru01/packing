<?php

namespace App\Enums;

/**
 * Hasil 1 percobaan timbang / hitung manual (packing_weighings.result).
 */
enum WeighingResult: string
{
    case Ok = 'ok';
    case Ng = 'ng';
    case ManualOk = 'manual_ok';
    case ManualNg = 'manual_ng';

    public function label(): string
    {
        return match ($this) {
            self::Ok => 'Timbang OK',
            self::Ng => 'Timbang NG',
            self::ManualOk => 'Hitung Manual OK',
            self::ManualNg => 'Hitung Manual Kurang/Lebih',
        };
    }

    public function passes(): bool
    {
        return $this === self::Ok || $this === self::ManualOk;
    }

    public function cssClass(): string
    {
        return $this->passes() ? 'status-ok' : 'status-mismatch';
    }
}
