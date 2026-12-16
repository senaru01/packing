<?php

namespace App\Enums;

/**
 * Hasil scan kanban child + label stok 7L saat pengiriman.
 */
enum DeliveryStatus: string
{
    case Ok = 'ok';
    case Mismatch = 'mismatch';
    case UnregisteredKanban = 'unregistered';
    case UnknownLabel = 'unknown_label';
    case AlreadyShipped = 'shipped';
    case NotInHeader = 'not_in_header';
    case HeaderPartDone = 'header_part_done';

    public function label(): string
    {
        return match ($this) {
            self::Ok => 'OK',
            self::Mismatch => 'Kanban & Label Berbeda',
            self::UnregisteredKanban => 'Kanban Bukan Part 7L',
            self::UnknownLabel => 'Label Tidak Ada di Stok 7L',
            self::AlreadyShipped => 'Label Sudah Pernah Dikirim',
            self::NotInHeader => 'Part Bukan Isi Header',
            self::HeaderPartDone => 'Part Sudah Lengkap di Header',
        };
    }

    /**
     * Kelas badge yang sudah ada di app.css.
     */
    public function cssClass(): string
    {
        return match ($this) {
            self::Ok => 'status-ok',
            self::Mismatch => 'status-mismatch',
            self::UnregisteredKanban, self::UnknownLabel => 'status-unregistered',
            self::AlreadyShipped, self::HeaderPartDone => 'status-duplicate',
            self::NotInHeader => 'status-mismatch',
        };
    }

    /**
     * Sama seperti packing: part berbeda (dengan label stok atau dengan isi Master Header) mengunci stasiun sampai Admin membuka.
     */
    public function locksStation(): bool
    {
        return in_array($this, self::lockingStatuses(), true);
    }

    /**
     * @return list<self>
     */
    public static function lockingStatuses(): array
    {
        return [self::Mismatch, self::NotInHeader];
    }
}
