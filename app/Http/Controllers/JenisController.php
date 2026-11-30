<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class JenisController extends Controller
{
    public function set(Request $request)
    {
        $request->validate(['jenis' => ['required', 'in:produsen,konsumen']]);

        $user = $request->user();

        // Enumerator tidak boleh mengubah mode jenis di luar jenis pasarnya
        if ($user && $user->role === 'enumerator') {
            $pasar = $user->market;
            if (! $pasar) {
                return back()->withErrors(['jenis' => 'Akun belum memiliki pasar. Hubungi admin.']);
            }
            if ($request->jenis !== $pasar->jenis) {
                session(['jenis' => $pasar->jenis]);
                abort(403, 'Enumerator tidak dapat mengubah mode harga di luar jenis pasarnya.');
            }
        }

        session(['jenis' => $request->jenis]);

        return back();
    }
}
