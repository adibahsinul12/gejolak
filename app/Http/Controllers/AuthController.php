<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Cek status aktif terlebih dahulu agar pesan error jelas berbahasa Indonesia
        $calon = User::where('email', $cred['email'])->first();
        if ($calon && ! $calon->aktif) {
            return back()
                ->withErrors(['email' => 'Akun Anda tidak aktif. Hubungi admin.'])
                ->onlyInput('email');
        }

        if (Auth::attempt($cred + ['aktif' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();
            // Jika enumerator memiliki pasar, paksa mode awal sesuai jenis pasarnya
            $jenisAwal = ($user->role === 'enumerator' && $user->market)
                ? $user->market->jenis
                : ($user->jenis_default ?? 'konsumen');
            session(['jenis' => $jenisAwal]);
            ActivityLog::catat('login', "Masuk sebagai {$user->role} (mode {$jenisAwal}).", $user->id);

            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withErrors(['email' => 'Email atau password salah.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        ActivityLog::catat('logout', 'Keluar dari sistem.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
