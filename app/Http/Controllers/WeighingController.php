<?php

namespace App\Http\Controllers;

use App\Enums\ScanStatus;
use App\Enums\WeighingResult;
use App\Models\User;
use App\Models\WeighingAttempt;
use App\Models\WeighingLog;
use App\Services\WeighingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu kerja TIMBANG TMMIN (pengganti FrmTimbangan di Form Timbangan Ekport.xlsb). Hanya menimbang, tidak mencetak label.
 */
class WeighingController extends Controller
{
    public function __construct(private WeighingService $weighing) {}

    public function index(Request $request): View
    {
        $lock = $this->weighing->activeLock($request->user());

        return view('weighing.index', [
            'user' => $request->user(),
            'todayCount' => $this->todayCount($request->user()),
            'lock' => $lock ? $this->presentLock($lock->load('part')) : null,
        ]);
    }

    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kanban' => ['required', 'string', 'max:255'],
            'label' => ['required', 'string', 'max:255'],
        ], [
            'kanban.required' => 'Scan QR kanban TMMIN dulu.',
            'label.required' => 'Scan QR label internal.',
        ]);

        if ($lock = $this->weighing->activeLock($request->user())) {
            return response()->json([
                'locked' => true,
                'message' => 'Stasiun terkunci karena kanban & label berbeda. Hubungi Admin untuk membuka kunci.',
                'lock' => $this->presentLock($lock->load('part')),
            ], 423);
        }

        $log = $this->weighing->scan($request->user(), $validated['kanban'], $validated['label']);
        $log->load('part');

        return response()->json([
            'locked' => $log->isLocked(),
            'lock' => $log->isLocked() ? $this->presentLock($log) : null,
            'message' => match ($log->status) {
                ScanStatus::Ok => "OK — timbang box {$log->qty} pcs, masukkan berat (gram).",
                ScanStatus::Mismatch => "KANBAN ({$log->part->part_no}) DAN LABEL (".($log->label_part_no ?? 'tidak terbaca').') BERBEDA! Cek kembali barangnya.',
                default => "Kode kanban {$log->kanban_code} belum terdaftar di Master Timbangan.",
            },
            'log' => $this->present($log),
        ]);
    }

    public function weigh(Request $request, WeighingLog $log): JsonResponse
    {
        $this->authorizeWeighing($request, $log);
        $validated = $request->validate(
            ['weight' => ['required', 'numeric', 'min:0', 'max:99999999']],
            ['weight.required' => 'Masukkan hasil timbangan (gram).', 'weight.numeric' => 'Hasil timbangan harus angka.'],
        );

        return $this->attemptResponse($log, $this->weighing->weigh($log, $request->user(), (float) $validated['weight']), $request->user());
    }

    public function manualCount(Request $request, WeighingLog $log): JsonResponse
    {
        $this->authorizeWeighing($request, $log);
        abort_unless($log->attempts()->where('result', WeighingResult::Ng)->exists(), 422, 'Hitung manual hanya setelah hasil timbang tidak standar.');
        $validated = $request->validate(
            ['qty' => ['required', 'integer', 'min:0', 'max:100000']],
            ['qty.required' => 'Masukkan jumlah hasil hitung manual (pcs).'],
        );

        return $this->attemptResponse($log, $this->weighing->manualCount($log, $request->user(), (int) $validated['qty']), $request->user());
    }

    /**
     * Buka kunci kanban & label berbeda dengan NIK + PIN Admin (sama seperti packing & Delivery 7L).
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

        if ($lock = $this->weighing->activeLock($request->user())) {
            $this->weighing->unlock($lock, $supervisor, $validated['note'] ?? null);
        }

        return response()->json(['message' => "Kunci dibuka oleh {$supervisor->name}."]);
    }

    private function authorizeWeighing(Request $request, WeighingLog $log): void
    {
        abort_unless($log->user_id === $request->user()->id, 403);
        abort_unless($log->awaitsWeighing(), 422, 'Box ini sudah selesai ditimbang / scan NG.');
    }

    private function attemptResponse(WeighingLog $log, WeighingAttempt $attempt, User $user): JsonResponse
    {
        $log->refresh()->load('part');
        $estimate = $attempt->weight !== null ? $log->estimateQty($attempt->weight) : null;

        $message = match ($attempt->result) {
            WeighingResult::Ok => 'HASIL SESUAI STANDAR, PART BISA DIKIRIM.',
            WeighingResult::Ng => 'HASIL TIMBANGAN TIDAK STANDAR — HITUNG MANUAL SATU PER SATU.',
            WeighingResult::ManualOk => "Hitung manual {$attempt->manual_qty} pcs sesuai qty kanban. Part bisa dikirim.",
            WeighingResult::ManualNg => $attempt->manual_qty < $log->qty
                ? 'Isi KURANG '.($log->qty - $attempt->manual_qty).' pcs. Tambahkan part, lalu timbang ulang.'
                : 'Isi LEBIH '.($attempt->manual_qty - $log->qty).' pcs. Kurangi part, lalu timbang ulang.',
        };

        return response()->json([
            'result' => $attempt->result->value,
            'passed' => $attempt->result->passes(),
            'message' => $message,
            'estimate_qty' => $estimate,
            'today_count' => $this->todayCount($user),
        ]);
    }

    /**
     * Box yang sudah lolos timbang (OK / hitung manual) hari ini.
     */
    private function todayCount(User $user): int
    {
        return WeighingLog::query()->whereBelongsTo($user)->whereNotNull('completed_at')->whereDate('completed_at', today())->count();
    }

    /**
     * @return array{kanban: ?string, label: ?string, at: string}
     */
    private function presentLock(WeighingLog $log): array
    {
        return [
            'kanban' => $log->part?->part_no ?? $log->kanban_code,
            'label' => $log->label_part_no ?? 'tidak terbaca',
            'at' => $log->created_at->format('d M Y H:i:s'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(WeighingLog $log): array
    {
        $part = $log->part;

        return [
            'id' => $log->id,
            'status' => $log->status->value,
            'kanban_code' => $log->kanban_code,
            'label_part_no' => $log->label_part_no,
            'qty' => $log->qty,
            'scanned_at' => $log->created_at->format('d M Y H:i:s'),
            'weigh_url' => $log->awaitsWeighing() ? route('weighing.weigh', $log) : null,
            'manual_url' => $log->awaitsWeighing() ? route('weighing.manual-count', $log) : null,
            'part' => $part ? [
                'part_no' => $part->part_no,
                'part_name' => $part->part_name,
                'image_url' => $part->imageUrl(),
                'standard' => $log->weight_per_box,
                'min' => $log->weight_min,
                'max' => $log->weight_max,
                'per_pcs' => $part->weight_per_pcs,
            ] : null,
        ];
    }
}
