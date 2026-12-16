<?php

namespace App\Enums;

/**
 * Cara kanban header (Master Header 7L) dianggap lengkap.
 */
enum HeaderMatchRule: string
{
    /** Semua part di master wajib dikirim, masing-masing 1 kanban child. */
    case All = 'all';

    /** Cukup 1 kanban child dari salah satu part (OR), mis. box yang kodenya belum dipecah customer. */
    case Any = 'any';

    public function label(): string
    {
        return match ($this) {
            self::All => 'SEMUA part (AND)',
            self::Any => 'SALAH SATU part (OR)',
        };
    }
}
