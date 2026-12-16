<?php

namespace App\Http\Controllers;

use App\Enums\Workstation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pilihan menu kerja operator setelah login. Ganti menu = keluar lalu login ulang.
 */
class WorkstationController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNotNeeded($request)) {
            return $redirect;
        }

        return view('workstation.select', ['workstations' => Workstation::cases()]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->redirectIfNotNeeded($request)) {
            return $redirect;
        }

        $validated = $request->validate(['workstation' => ['required', Rule::enum(Workstation::class)]]);
        $workstation = Workstation::from($validated['workstation']);

        $request->session()->put(Workstation::SESSION_KEY, $workstation->value);

        return redirect()->to($workstation->homeUrl());
    }

    /**
     * Admin tidak perlu memilih menu; operator yang sudah memilih tidak bisa ganti tanpa logout.
     */
    private function redirectIfNotNeeded(Request $request): ?RedirectResponse
    {
        if ($request->user()->role->canViewReport()) {
            return redirect()->route('packing.index');
        }

        $current = Workstation::tryFrom((string) $request->session()->get(Workstation::SESSION_KEY));

        return $current ? redirect()->to($current->homeUrl()) : null;
    }
}
