<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user()->load(['market', 'markets']);

        return view('profil.index', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'jabatan'       => ['nullable', 'string', 'max:120'],
            'no_hp'         => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]*$/'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'name.required'                => 'Nama lengkap wajib diisi.',
            'no_hp.regex'                  => 'Format nomor HP/WA hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
        ]);

        $user = auth()->user();

        // Hanya ubah kolom biodata; role, username, pasar, dan status tetap dikunci oleh Admin
        $user->update([
            'name'          => trim($data['name']),
            'jabatan'       => filled($data['jabatan'] ?? null) ? trim($data['jabatan']) : null,
            'no_hp'         => filled($data['no_hp'] ?? null) ? trim($data['no_hp']) : null,
            'tanggal_lahir' => $data['tanggal_lahir'] ?: null,
        ]);

        ActivityLog::catat('ubah_profil', 'Pengguna memperbarui biodata profil ('.$user->username.').', $user->id);

        return redirect()->route('profil.show')->with('ok', 'Biodata profil berhasil diperbarui.');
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
