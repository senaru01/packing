<?php

namespace App\Http\Middleware;

use App\Enums\PackingLine;
use App\Enums\Workstation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Operator wajib memilih 1 menu setelah login dan hanya boleh membuka menu tersebut.
 * Admin & Super Admin tidak dibatasi.
 */
class EnsureWorkstation
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role->canViewReport()) {
            return $next($request);
        }

        $workstation = Workstation::tryFrom((string) $request->session()->get(Workstation::SESSION_KEY));

        if (! $workstation) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Pilih menu kerja terlebih dahulu (login ulang).'], 409)
                : redirect()->route('workstation.select');
        }

        if ($this->allows($request, $workstation)) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => "Menu ini bukan menu {$workstation->label()}. Keluar lalu login ulang untuk ganti menu."], 403)
            : redirect()->to($workstation->homeUrl());
    }

    private function allows(Request $request, Workstation $workstation): bool
    {
        $line = $workstation->packingLine();

        if ($request->routeIs('weighing.*')) {
            return $workstation === Workstation::Weighing;
        }

        if ($request->routeIs('delivery.*')) {
            return $workstation === Workstation::Delivery7l;
        }

        if ($request->routeIs('packing.line')) {
            $routeLine = $request->route('line');

            return $line !== null && ($routeLine instanceof PackingLine ? $routeLine : PackingLine::tryFrom((string) $routeLine)) === $line;
        }

        if ($request->routeIs('packing.scan')) {
            return $line !== null && PackingLine::tryFrom((string) $request->input('line', PackingLine::Adm->value)) === $line;
        }

        if ($request->routeIs('packing.unlock', 'packing.special-tag', 'label.*')) {
            return $line !== null;
        }

        // "/" diarahkan ke menu operator; halaman admin (Report, Master Part, dst.) tetap dijaga gate masing-masing.
        return ! $request->routeIs('packing.index');
    }
}
