<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class JenisController extends Controller
{
    public function set(Request $request)
    {
        $request->validate(['jenis' => ['required', 'in:produsen,konsumen']]);

        $user = $request->user();

        // Enumerator tidak boleh mengubah mode jenis di luar jenis pasar yang ditugaskan kepadanya
        if ($user && $user->role === 'enumerator') {
            $allowedJenis = $user->allowedJenis();
            if (empty($allowedJenis)) {
                return back()->withErrors(['jenis' => 'Akun belum memiliki pasar. Hubungi admin.']);
            }
            if (! in_array($request->jenis, $allowedJenis, true)) {
                session(['jenis' => $allowedJenis[0]]);
                abort(403, 'Enumerator tidak dapat mengubah mode harga di luar jenis pasarnya.');
            }
        }

        session(['jenis' => $request->jenis]);

        return back();
    }
}
