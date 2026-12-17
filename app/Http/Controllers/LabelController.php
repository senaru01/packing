<?php

namespace App\Http\Controllers;

use App\Enums\LabelType;
use App\Enums\PackingLine;
use App\Enums\ScanStatus;
use App\Models\LabelPrint;
use App\Models\PackingLog;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pengganti sheet "Report" & "ReportSpcial" (ADM D40L & TMMIN CEVD) + Module1 (generator QR VBA).
 * QR dibuat server-side (SVG) sehingga tidak perlu hapus/gambar ulang shape seperti di Excel.
 */
class LabelController extends Controller
{
    public function main(Request $request, PackingLog $log): View
    {
        abort_unless($log->status === ScanStatus::Ok && $log->casemark && ! $log->line->buildsStock(), 404);
        $this->authorizePrint($request, $log);

        $log->load('part', 'user');
        $autoPrint = $request->boolean('print', true);

        if ($autoPrint) {
            $log->recordPrint();
            LabelPrint::recordPacking($request->user(), $log, LabelType::Box);
        }

        return view($log->line === PackingLine::Adm ? 'label.adm' : 'label.main', [
            'log' => $log,
            'qr' => $this->qr($log->mainQrContent()),
            'autoPrint' => $autoPrint,
        ]);
    }

    public function special(Request $request, PackingLog $log, int $tag): View
    {
        abort_unless($log->status === ScanStatus::Ok && $log->part && $log->usesSpecialTags(), 404);
        $this->authorizePrint($request, $log);

        abort_unless($tag >= 1 && $tag <= $log->specialTagTotal(), 404);

        $log->load('part', 'user');
        $autoPrint = $request->boolean('print', true);

        if ($autoPrint) {
            LabelPrint::recordPacking($request->user(), $log, LabelType::Child, $tag);
        }

        return view('label.special', [
            'log' => $log,
            'tag' => $tag,
            'tagTotal' => $log->specialTagTotal(),
            'tagQty' => $log->specialTagQty($tag),
            'qr' => $this->qr($log->specialTagQrContent($tag)),
            'autoPrint' => $autoPrint,
        ]);
    }

    /**
     * Operator hanya bisa cetak label hasil scan sendiri; Admin / Super Admin boleh cetak ulang dari Report.
     * Label special boleh dicetak operator lain yang melanjutkan box yang label special-nya belum lengkap.
     */
    private function authorizePrint(Request $request, PackingLog $log): void
    {
        abort_unless($log->user_id === $request->user()->id || Gate::allows('view-report') || $log->usesSpecialTags(), 403);
    }

    private function qr(string $data): string
    {
        return (new QRCode(new QROptions([
            'eccLevel' => EccLevel::M,
            'quietzoneSize' => 1,
        ])))->render($data);
    }
}
