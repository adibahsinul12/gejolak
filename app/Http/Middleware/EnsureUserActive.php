<?php

namespace App\Http\Middleware;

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

            return redirect()->route('login')
                ->withErrors(['username' => 'Akun Anda tidak aktif. Hubungi admin.']);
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
