<?php

namespace App\Enums;

/**
 * Menu kerja yang dipilih operator saat login. Operator terkunci di 1 menu sampai keluar (logout).
 */
enum Workstation: string
{
    case Adm = 'adm';
    case Tmmin = 'tmmin';
    case Export7l = 'export7l';
    case Delivery7l = 'delivery7l';
    case Weighing = 'timbang';

    public const SESSION_KEY = 'workstation';

    public function label(): string
    {
        return $this->packingLine()?->label() ?? match ($this) {
            self::Weighing => 'TIMBANG TMMIN',
            default => 'DELIVERY 7L',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Adm => 'Packing export PT ADM — scan E-Kanban & label internal.',
            self::Tmmin => 'Packing PT TMMIN — scan kanban TMMIN & label internal.',
            self::Export7l => 'Pembentukan stok export 7L — scan label internal, cetak label stok.',
            self::Delivery7l => 'Delivery 7L — kanban header, kanban child vs label stok 7L.',
            self::Weighing => 'Timbang box TMMIN — scan kanban & label, timbang, hitung manual bila tidak standar.',
        };
    }

    /**
     * Line packing untuk menu packing, null untuk Delivery 7L & Timbang TMMIN.
     */
    public function packingLine(): ?PackingLine
    {
        return PackingLine::tryFrom($this->value);
    }

    public function homeUrl(): string
    {
        $line = $this->packingLine();

        if ($line) {
            return route('packing.line', $line);
        }

        return $this === self::Weighing ? route('weighing.index') : route('delivery.index');
    }
}
