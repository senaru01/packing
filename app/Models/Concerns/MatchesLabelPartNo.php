<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Cek part no di QR label internal terhadap label_pattern (atau part_no). Mendukung wildcard * dan ?.
 */
trait MatchesLabelPartNo
{
    public function matchesLabelPartNo(?string $labelPartNo): bool
    {
        if (blank($labelPartNo)) {
            return false;
        }

        $pattern = mb_strtoupper($this->label_pattern ?: $this->part_no);
        $labelPartNo = mb_strtoupper($labelPartNo);

        if (! Str::contains($pattern, ['*', '?'])) {
            return $pattern === $labelPartNo;
        }

        $regex = '/^'.str_replace(['\*', '\?'], ['.*', '.'], preg_quote($pattern, '/')).'$/';

        return (bool) preg_match($regex, $labelPartNo);
    }
}
