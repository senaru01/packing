<?php

namespace App\Models;

use App\Enums\LabelType;
use App\Enums\TraceApp;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jejak 1 kali cetak label (History & Tracer): siapa, kapan, label apa, dipasangkan dengan kanban / label internal apa.
 */
#[Fillable([
    'user_id', 'app', 'type', 'packing_log_id', 'delivery_id', 'tag_no', 'print_no',
    'part_no', 'qty', 'qr_content', 'kanban_raw', 'label_raw',
])]
class LabelPrint extends Model
{
    /**
     * Label box (ADM / TMMIN) atau label anakan (special per kantong) hasil scan packing.
     */
    public static function recordPacking(User $user, PackingLog $log, LabelType $type, ?int $tag = null): self
    {
        $log->loadMissing('part');

        return self::recordNext($user, [
            'app' => TraceApp::fromLine($log->line),
            'type' => $type,
            'packing_log_id' => $log->id,
            'tag_no' => $tag,
            'part_no' => $log->part?->part_no ?? $log->ekanban_part_no,
            'qty' => $tag ? $log->specialTagQty($tag) : $log->qty,
            'qr_content' => $tag ? $log->specialTagQrContent($tag) : $log->mainQrContent(),
            'kanban_raw' => $log->line->requiresKanban() ? $log->ekanban_raw : null,
            'label_raw' => $log->label_raw,
        ]);
    }

    /**
     * Label selesai konfirmasi Delivery 7L: 1 label gabungan untuk semua kanban child OK di 1 header.
     *
     * @param  Collection<int, DeliveryItem>  $items
     */
    public static function recordDelivery(User $user, Delivery $delivery, Collection $items): self
    {
        return self::recordNext($user, [
            'app' => TraceApp::Delivery7l,
            'type' => LabelType::Confirmation,
            'delivery_id' => $delivery->id,
            'part_no' => mb_substr($items->map(fn (DeliveryItem $item): ?string => $item->part?->part_no)->filter()->unique()->implode(', '), 0, 255),
            'qty' => (int) $items->sum('qty'),
            'qr_content' => $delivery->confirmationQrContent($items),
            'kanban_raw' => mb_substr((string) $delivery->header_raw, 0, 255),
            'label_raw' => mb_substr($items->pluck('label_raw')->implode(' | '), 0, 255),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private static function recordNext(User $user, array $attributes): self
    {
        $previous = self::query()
            ->where('type', $attributes['type'])
            ->where('packing_log_id', $attributes['packing_log_id'] ?? null)
            ->where('delivery_id', $attributes['delivery_id'] ?? null)
            ->where('tag_no', $attributes['tag_no'] ?? null)
            ->count();

        return self::create([...$attributes, 'user_id' => $user->id, 'print_no' => $previous + 1]);
    }

    public function isReprint(): bool
    {
        return $this->print_no > 1;
    }

    /**
     * Cocokkan QR apa pun: isi QR label, kanban / header pasangan, label internal, part no.
     *
     * @param  Builder<LabelPrint>  $query
     */
    public function scopeMatching(Builder $query, string $search): void
    {
        $like = "%{$search}%";

        $query->where(fn (Builder $query) => $query
            ->where('qr_content', 'like', $like)
            ->orWhere('kanban_raw', 'like', $like)
            ->orWhere('label_raw', 'like', $like)
            ->orWhere('part_no', 'like', $like));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PackingLog, $this>
     */
    public function packingLog(): BelongsTo
    {
        return $this->belongsTo(PackingLog::class);
    }

    /**
     * @return BelongsTo<Delivery, $this>
     */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'app' => TraceApp::class,
            'type' => LabelType::class,
            'tag_no' => 'integer',
            'print_no' => 'integer',
            'qty' => 'integer',
        ];
    }
}
