<?php

namespace App\Services;

/**
 * Pengganti rumus parsing di sheet D40L baris 1 (kolom F, M, P).
 */
class QrParser
{
    private const PART_NO_LENGTH = 11;

    private const TMMIN_KANBAN_LENGTH = 14;

    /**
     * QR E-Kanban customer, contoh:
     * M13-STE-10101-00#66130-BZ010-00-KZ#00020#001-001#0#20240127#F-12#3
     *
     * @return array{module_no: ?string, part_no: ?string, qty: ?int}
     */
    public function parseEkanban(string $raw): array
    {
        $raw = mb_strtoupper(trim($raw));

        if (! str_contains($raw, '#')) {
            return ['module_no' => null, 'part_no' => null, 'qty' => null];
        }

        $segments = explode('#', $raw);
        $partNo = mb_substr($segments[1] ?? '', 0, self::PART_NO_LENGTH);
        $qty = $segments[2] ?? null;

        return [
            'module_no' => mb_substr($raw, 0, 13),
            'part_no' => $partNo !== '' ? $partNo : null,
            'qty' => is_numeric($qty) ? (int) $qty : null,
        ];
    }

    /**
     * QR kanban child export 7L (Delivery 7L), contoh:
     * "KBN1261447652      827150DM600000650001           807B938W827150DM6000A64789202612009170000056"
     * = "KBN" + no manifest 10 digit + spasi + part no 10 karakter tanpa "-" (827150DM60 → 82715-0DM60).
     */
    public function parseChildKanban(string $raw): ?string
    {
        if (! preg_match('/^KBN\d{10}\s*([0-9A-Z]{5})([0-9A-Z]{5})/', mb_strtoupper(trim($raw)), $matches)) {
            return null;
        }

        return $matches[1].'-'.$matches[2];
    }

    /**
     * QR kanban TMMIN, contoh 896670K1900052 (14 karakter) atau 82715BZR3000 (12 karakter).
     * Sama seperti TxtEkanban_Exit di VBA CEVD: kode < 14 karakter diberi akhiran "SPR".
     *
     * @return list<string> kandidat kode untuk dicari di master part (paling spesifik dulu)
     */
    public function tmminKanbanCandidates(string $raw): array
    {
        $code = str_replace(' ', '', mb_strtoupper(trim($raw)));

        if ($code === '') {
            return [];
        }

        if (mb_strlen($code) < self::TMMIN_KANBAN_LENGTH) {
            return [$code.'SPR'];
        }

        return array_values(array_unique([$code, mb_substr($code, 0, self::TMMIN_KANBAN_LENGTH)]));
    }

    /**
     * QR label internal, contoh: T 12 L 23 A_4_66130-BZ010_1
     * Part no = 5 karakter sebelum tanda "-" pertama + 11 karakter.
     */
    public function parseLabel(string $raw): ?string
    {
        $raw = mb_strtoupper(trim($raw));
        $dashPosition = mb_strpos($raw, '-');

        if ($dashPosition === false || $dashPosition < 5) {
            return null;
        }

        $partNo = mb_substr($raw, $dashPosition - 5, self::PART_NO_LENGTH);

        return mb_strlen($partNo) === self::PART_NO_LENGTH ? $partNo : null;
    }
}
