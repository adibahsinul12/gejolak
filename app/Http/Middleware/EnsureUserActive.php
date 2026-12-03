<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun Anda tidak aktif. Hubungi admin.'], 403);
            }

            return redirect()->route('login')
                ->withErrors(['username' => 'Akun Anda tidak aktif. Hubungi admin.']);
        }

        // Kunci / logout otomatis jika sesi diam (idle) melebihi batas (bawaan 300 detik)
        if ($user) {
            $batasDetik = max(30, (int) config('session.idle_timeout', 300));
            $terakhir = $request->session()->get('last_activity_at');

            if ($terakhir && (time() - (int) $terakhir) > $batasDetik) {
                ActivityLog::catat('logout_idle', "Sesi dikunci otomatis karena tidak aktif melebihi {$batasDetik} detik.", $user->id);
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Sesi terkunci otomatis karena tidak ada aktivitas.'], 401);
                }

                return redirect()->route('login')
                    ->withErrors(['username' => 'Sesi terkunci otomatis karena tidak ada aktivitas selama 5 menit (300 detik). Silakan masuk kembali.']);
            }

            $request->session()->put('last_activity_at', time());
        }

        // Pastikan sesi jenis enumerator selalu selaras dengan jenis pasarnya
        if ($user && $user->role === 'enumerator' && $user->market_id) {
            $market = $user->market;
            if ($market && session('jenis') !== $market->jenis) {
                session(['jenis' => $market->jenis]);
            }
        }

        return $next($request);
    }
}
