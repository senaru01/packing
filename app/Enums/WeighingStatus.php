<?php

namespace App\Enums;

/**
 * Hasil timbang 1 box (weighing_logs.result). Null = scan NG, box tidak ditimbang.
 */
enum WeighingStatus: string
{
    /** Scan OK, box belum lolos timbang. */
    case Pending = 'pending';

    /** Berat masuk range standar. */
    case Ok = 'ok';

    /** Berat di luar range, lolos setelah dihitung manual satu per satu. */
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Selesai',
            self::Ok => 'Timbang OK',
            self::Manual => 'OK Hitung Manual',
        };
    }

    public function cssClass(): string
    {
        return $this === self::Pending ? 'status-unregistered' : 'status-ok';
    }

    public function passed(): bool
    {
        return $this !== self::Pending;
    }
}
