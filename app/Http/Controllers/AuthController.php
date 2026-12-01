<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    private const MAX_PERCOBAAN = 5;
    private const JENDELA_DETIK = 60;

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:100'],
        ]);

        // Kunci rate limiter per kombinasi username + IP (anti brute-force)
        $kunciLimit = 'login:'.mb_strtolower(trim($cred['username'])).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunciLimit, self::MAX_PERCOBAAN)) {
            $detik = RateLimiter::availableIn($kunciLimit);
            ActivityLog::catat('login_diblokir', "Percobaan login diblokir sementara untuk username '{$cred['username']}' ({$detik} dtk).", null);

            return back()
                ->withErrors(['username' => "Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik."])
                ->onlyInput('username');
        }

        // Cek status aktif terlebih dahulu agar pesan error jelas berbahasa Indonesia
        $calon = User::where('username', $cred['username'])->first();
        if ($calon && ! $calon->aktif) {
            RateLimiter::hit($kunciLimit, self::JENDELA_DETIK);
            ActivityLog::catat('login_gagal', "Login ditolak (akun nonaktif) untuk username '{$cred['username']}'.", $calon->id);

            return back()
                ->withErrors(['username' => 'Akun Anda tidak aktif. Hubungi admin.'])
                ->onlyInput('username');
        }

        if (Auth::attempt($cred + ['aktif' => true], false)) {
            RateLimiter::clear($kunciLimit);
            $request->session()->regenerate();

            $user = Auth::user();
            // Jika enumerator memiliki pasar, paksa mode awal sesuai jenis pasarnya
            $jenisAwal = ($user->role === 'enumerator' && $user->market)
                ? $user->market->jenis
                : ($user->jenis_default ?? 'konsumen');
            session([
                'jenis'            => $jenisAwal,
                'last_activity_at' => time(),
            ]);
            ActivityLog::catat('login', "Masuk sebagai {$user->role} (mode {$jenisAwal}).", $user->id);

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($kunciLimit, self::JENDELA_DETIK);
        ActivityLog::catat('login_gagal', "Gagal login dengan username '{$cred['username']}'.", $calon?->id);

        return back()
            ->withErrors(['username' => 'Username atau password salah.'])
            ->onlyInput('username');
    }

    public function logout(Request $request)
    {
        $alasan = (string) $request->input('alasan', '');
        if ($alasan === 'idle') {
            ActivityLog::catat('logout_idle', 'Sesi dikunci otomatis karena tidak aktif selama 300 detik.');
        } else {
            ActivityLog::catat('logout', 'Keluar dari sistem.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($alasan === 'idle') {
            return redirect()->route('login')
                ->withErrors(['username' => 'Sesi terkunci otomatis karena tidak ada aktivitas selama 5 menit (300 detik). Silakan masuk kembali.']);
        }

        return redirect()->route('login');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function storeForgotPassword(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'catatan'  => ['nullable', 'string', 'max:200'],
        ], [
            'username.required' => 'Username wajib diisi.',
        ]);

        $username = trim($data['username']);
        $user = User::where('username', $username)->where('aktif', true)->first();

        if ($user) {
            // Hindari duplikasi pengajuan menunggu untuk akun yang sama
            $sudahAda = PasswordResetRequest::where('user_id', $user->id)
                ->where('status', 'menunggu')
                ->exists();

            if (! $sudahAda) {
                PasswordResetRequest::create([
                    'user_id'    => $user->id,
                    'catatan'    => filled($data['catatan'] ?? null) ? trim($data['catatan']) : null,
                    'status'     => 'menunggu',
                    'ip_address' => $request->ip(),
                ]);
                ActivityLog::catat('minta_reset_password', "Pengajuan reset kata sandi untuk username '{$user->username}'.", $user->id);
            }
        }

        return redirect()->route('login')->with(
            'ok',
            'Jika username terdaftar dan aktif, permintaan reset kata sandi telah dikirim ke Admin. Silakan hubungi Admin untuk mendapatkan kata sandi sementara.'
        );
    }
}
