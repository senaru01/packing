<?php

namespace App\Enums;

/**
 * Aplikasi / menu kerja yang tercatat di History & Tracer.
 */
enum TraceApp: string
{
    case Adm = 'adm';
    case Tmmin = 'tmmin';
    case Export7l = 'export7l';
    case Delivery7l = 'delivery7l';
    case Weighing = 'timbang';

    public static function fromLine(PackingLine $line): self
    {
        return self::from($line->value);
    }

    public function label(): string
    {
        return match ($this) {
            self::Adm => 'Packing ADM D40L',
            self::Tmmin => 'Packing TMMIN PBOD',
            self::Export7l => 'Packing Export 7L',
            self::Delivery7l => 'Delivery 7L',
            self::Weighing => 'Timbang TMMIN',
        };
    }

    /**
     * Line packing untuk aplikasi packing, null untuk Delivery 7L / Timbang.
     */
    public function packingLine(): ?PackingLine
    {
        return PackingLine::tryFrom($this->value);
    }
}
