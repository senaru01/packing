<?php

namespace App\Enums;

/**
 * Aplikasi / stasiun packing. Tiap line punya format QR customer & master part sendiri,
 * user (NIK) dipakai bersama.
 */
enum PackingLine: string
{
    case Adm = 'adm';
    case Tmmin = 'tmmin';
    case Export7l = 'export7l';

    /**
     * Line yang punya master part sendiri (Export 7L memakai master TMMIN dock 7L).
     *
     * @return list<self>
     */
    public static function masterLines(): array
    {
        return [self::Adm, self::Tmmin];
    }

    /**
     * Line master part yang dipakai untuk mencari part.
     */
    public function partLine(): self
    {
        return $this === self::Export7l ? self::Tmmin : $this;
    }

    /**
     * Export 7L hanya scan QR label internal (tanpa kanban customer).
     */
    public function requiresKanban(): bool
    {
        return $this !== self::Export7l;
    }

    /**
     * Export 7L: setiap label special yang tercetak menjadi stok, tanpa label box.
     */
    public function buildsStock(): bool
    {
        return $this === self::Export7l;
    }

    public function label(): string
    {
        return match ($this) {
            self::Adm => 'ADM D40L',
            self::Tmmin => 'TMMIN PBOD',
            self::Export7l => 'EXPORT 7L',
        };
    }

    public function customer(): string
    {
        return match ($this) {
            self::Adm => 'PT ADM',
            self::Tmmin, self::Export7l => 'PT TMMIN',
        };
    }

    /**
     * Kanban TMMIN berisi kode part yang sama untuk setiap box, jadi tidak bisa dipakai untuk cek scan ganda.
     */
    public function rejectsDuplicateKanban(): bool
    {
        return $this === self::Adm;
    }

    public function ekanbanCaption(): string
    {
        return match ($this) {
            self::Adm => 'Kode E-Kanban (QR Customer)',
            self::Tmmin => 'Kode Kanban TMMIN (QR Customer)',
            self::Export7l => 'Tidak perlu scan kanban',
        };
    }
}
