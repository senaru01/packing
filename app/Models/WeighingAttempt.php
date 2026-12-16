<?php

namespace App\Models;

use App\Enums\WeighingResult;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 1 percobaan timbang, atau hasil hitung manual, untuk 1 box.
 */
#[Fillable(['weighing_log_id', 'user_id', 'result', 'weight', 'manual_qty'])]
class WeighingAttempt extends Model
{
    /**
     * @return BelongsTo<WeighingLog, $this>
     */
    public function log(): BelongsTo
    {
        return $this->belongsTo(WeighingLog::class, 'weighing_log_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => WeighingResult::class,
            'weight' => 'float',
            'manual_qty' => 'integer',
        ];
    }
}
