<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user()->load('market');

        return view('profil.index', compact('user'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password_lama.required'  => 'Kata sandi saat ini wajib diisi.',
            'password_baru.required'  => 'Kata sandi baru wajib diisi.',
            'password_baru.min'       => 'Kata sandi baru minimal 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = auth()->user();

        if (! Hash::check($request->input('password_lama'), $user->password)) {
            return back()->withErrors([
                'password_lama' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        $user->update([
            'password' => $request->input('password_baru'),
        ]);

        // Regenerasi ID sesi setelah perubahan kata sandi untuk mencegah session fixation
        $request->session()->regenerate();

        ActivityLog::catat('ubah_password', 'Pengguna mengubah kata sandi akun sendiri ('.$user->username.').', $user->id);

        return redirect()->route('profil.show')->with('ok', 'Kata sandi berhasil diperbarui.');
    }
}
