<?php

namespace App\Http\Controllers;

use App\Enums\PackingLine;
use App\Enums\ScanStatus;
use App\Http\Requests\ScanRequest;
use App\Models\PackingLog;
use App\Models\PartKeypoint;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\PackingScanService;
use App\Services\StockRefillService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackingController extends Controller
{
    public function __construct(private PackingScanService $scanner, private StockRefillService $refill) {}

    public const SESSION_LINE = 'packing.line';

    /**
     * Halaman packing. Line terakhir yang dipilih diingat per sesi (satu PC = satu stasiun).
     */
    public function index(Request $request, ?PackingLine $line = null): View
    {
        $user = $request->user();

        if ($line) {
            $request->session()->put(self::SESSION_LINE, $line->value);
        }

        $line ??= PackingLine::tryFrom((string) $request->session()->get(self::SESSION_LINE)) ?? PackingLine::Adm;

        return view('packing.index', [
            'line' => $line,
            'user' => $user,
            'lock' => $this->scanner->activeLock($user),
            'todayCount' => $this->todayCount($user, $line),
            'refillList' => $line->buildsStock() ? $this->refill->belowMinimum() : collect(),
        ]);
    }

    public function scan(ScanRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($lock = $this->scanner->activeLock($user)) {
            return response()->json([
                'locked' => true,
                'message' => 'Stasiun terkunci karena abnormal. Hubungi Admin untuk membuka kunci.',
                'log' => $this->present($lock),
            ], 423);
        }

        $log = $this->scanner->scan($user, (string) $request->validated('ekanban'), $request->validated('label'), $request->line());
        $log->load('part.keypoints');

        return response()->json([
            'locked' => $log->isLocked(),
            'resumed' => $log->resumed,
            'message' => $this->message($log),
            'log' => $this->present($log),
            'today_count' => $this->todayCount($user, $request->line()),
        ]);
    }

    /**
     * Pengganti FrmLock: buka kunci dengan NIK + PIN Admin (bukan password hardcode).
     */
    public function unlock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string'],
            'pin' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'nik.required' => 'NIK Admin wajib diisi.',
            'pin.required' => 'PIN wajib diisi.',
        ]);

        $supervisor = User::findUnlocker($validated['nik'], $validated['pin']);

        if (! $supervisor) {
            return response()->json(['message' => 'NIK / PIN Admin salah.'], 422);
        }

        $lock = $this->scanner->activeLock($request->user());

        if ($lock) {
            $this->scanner->unlock($lock, $supervisor, $validated['note'] ?? null);
        }

        return response()->json(['message' => "Kunci dibuka oleh {$supervisor->name}."]);
    }

    /**
     * Pengganti CmdSpcial: cetak tag packing spesial, label utama tercetak saat tag terakhir.
     */
    public function specialTag(Request $request, PackingLog $log): JsonResponse
    {
        // Operator lain boleh melanjutkan label special yang belum lengkap (scan ulang label internal yang sama).
        abort_unless($log->status === ScanStatus::Ok && ($log->user_id === $request->user()->id || $log->specialTagsRemaining() > 0), 403);
        $log->load('part');
        abort_unless($log->usesSpecialTags(), 422, 'Part ini tidak memiliki packing spesial.');

        $tag = $this->scanner->printSpecialTag($log);

        if ($tag === null) {
            return response()->json(['message' => 'Semua label special sudah dicetak.'], 422);
        }

        $log->refresh();
        $remaining = $log->specialTagsRemaining();
        $buildsStock = $log->line->buildsStock();

        return response()->json([
            'tag_no' => $tag,
            'remaining' => $remaining,
            'completed' => $remaining === 0,
            'special_label_url' => route('label.special', [$log, $tag]),
            // Export 7L tidak mencetak label box: stok dicampur di proses berikutnya.
            'main_label_url' => $remaining === 0 && ! $buildsStock ? route('label.main', $log) : null,
            'today_count' => $buildsStock ? $this->todayCount($request->user(), $log->line) : null,
            'stock' => $buildsStock ? [
                'added_qty' => $log->specialTagQty($tag),
                ...StockMovement::balanceFor($log->part),
            ] : null,
        ]);
    }

    /**
     * Pencapaian hari ini per line: jumlah box OK, atau jumlah label stok untuk Export 7L.
     */
    private function todayCount(User $user, PackingLine $line): int
    {
        if ($line->buildsStock()) {
            return (int) StockMovement::query()
                ->whereBelongsTo($user)
                ->where('type', StockMovement::TYPE_IN)
                ->whereDate('created_at', today())
                ->sum('bags');
        }

        return PackingLog::query()->ok()->whereBelongsTo($user)->where('line', $line)->whereDate('created_at', today())->count();
    }

    private function message(PackingLog $log): string
    {
        if ($log->resumed) {
            return "Label ini sudah discan {$log->created_at->format('d M Y H:i')} oleh {$log->user->name}, label special baru {$log->special_tags_printed}/{$log->specialTagTotal()}. Lanjutkan cetak sisa {$log->specialTagsRemaining()} label special.";
        }

        if ($log->status === ScanStatus::Duplicate && $first = $this->scanner->firstLabelScan((string) $log->label_hash, $log->id)) {
            return "LABEL INTERNAL SUDAH DISCAN {$first->created_at->format('d M Y H:i')} oleh {$first->user->name} ({$first->line->label()}). Satu label hanya boleh discan 1x"
                .($first->line->buildsStock() ? ' — sudah menjadi stok 7L.' : '. Gunakan menu Report untuk cetak ulang.');
        }

        return match ($log->status) {
            ScanStatus::Ok => 'OK — Part sesuai, ikuti keypoint packing.',
            ScanStatus::Mismatch => "E-KANBAN ({$log->ekanban_part_no}) DAN LABEL ({$log->label_part_no}) BERBEDA! Cek kembali kesesuaian barang.",
            ScanStatus::Unregistered => match ($log->line) {
                PackingLine::Tmmin => "Kode kanban {$log->module_no} belum terdaftar di master part TMMIN.",
                PackingLine::Export7l => "Part {$log->ekanban_part_no} bukan part export 7L (cek dock 7L di Master Part TMMIN).",
                PackingLine::Adm => "Part {$log->ekanban_part_no} belum terdaftar di master data.",
            },
            ScanStatus::Duplicate => $log->line === PackingLine::Export7l
                ? 'Label internal ini sudah pernah dijadikan stok 7L.'
                : 'E-Kanban ini sudah pernah discan & dicetak. Gunakan menu Report untuk cetak ulang.',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function present(PackingLog $log): array
    {
        $part = $log->part;

        return [
            'id' => $log->id,
            'line' => $log->line->value,
            'status' => $log->status->value,
            'status_label' => $log->status->label(),
            'ekanban_part_no' => $log->ekanban_part_no,
            'label_part_no' => $log->label_part_no,
            'module_no' => $log->module_no,
            'qty' => $log->qty,
            'scanned_at' => $log->created_at->format('d M Y H:i:s'),
            'label_url' => $log->status === ScanStatus::Ok && ! $log->line->buildsStock() ? route('label.main', $log) : null,
            'special_tag_url' => $log->status === ScanStatus::Ok && $log->usesSpecialTags() ? route('packing.special-tag', $log) : null,
            'special_tags_printed' => (int) $log->special_tags_printed,
            'part' => $part ? [
                'part_no' => $part->part_no,
                'part_name' => $part->part_name,
                'adm_code' => $part->line === PackingLine::Adm ? $part->adm_code : $part->dock,
                'customer_code' => $part->customerCode(),
                'unique_step' => $part->unique_step,
                'qty_per_box' => $part->qty_per_box,
                'box_type' => $part->box_type,
                'customer' => $part->customer,
                'cycle_time_seconds' => $part->cycle_time_seconds,
                'anti_rust_oil' => $part->anti_rust_oil,
                'special_packing' => $log->usesSpecialTags() ? [
                    'qty' => $log->specialTagQty(1),
                    'type' => $part->special_packing_type ?: 'Box',
                    'tag_count' => $log->specialTagTotal(),
                ] : null,
                'stock' => $log->line->buildsStock() ? StockMovement::balanceFor($part) : null,
                'illustration_url' => $part->illustrationUrl(),
                'keypoints' => $part->keypoints->map(fn (PartKeypoint $keypoint): array => [
                    'sequence' => $keypoint->sequence,
                    'material' => $keypoint->material,
                    'packing_type' => $keypoint->packing_type,
                    'qty' => $keypoint->qty,
                    'image_url' => $keypoint->imageUrl(),
                ])->values(),
            ] : null,
        ];
    }
}
