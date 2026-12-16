<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Login mandiri cukup dengan NIK (scan ID card / ketik), pengganti FrmLog.
 */
class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
        ]);

        $user = User::query()
            ->where('nik', trim($validated['nik']))
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return back()
                ->withErrors(['nik' => 'NIK tidak terdaftar atau tidak aktif.'])
                ->onlyInput('nik');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        // Operator selalu memilih menu kerja dulu; Admin / Super Admin langsung masuk seperti biasa.
        if (! $user->role->canViewReport()) {
            return redirect()->route('workstation.select')
                ->with('welcome', "Selamat datang, {$user->name}");
        }

        return redirect()->intended(route('packing.index'))
            ->with('welcome', "Selamat datang, {$user->name}");
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
