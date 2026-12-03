<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Market;
use Illuminate\Http\Request;

class EmergencyMarketController extends Controller
{
    public function activate(Request $request)
    {
        $user = $request->user();
        if (! $user || $user->role !== 'enumerator') {
            abort(403, 'Fitur izin bantuan pasar khusus untuk enumerator.');
        }

        $data = $request->validate([
            'market_id' => ['required', 'integer', 'exists:markets,id'],
            'alasan'    => ['required', 'string', 'min:5', 'max:200'],
        ], [
            'market_id.required' => 'Pilih pasar tujuan bantuan.',
            'alasan.required'    => 'Alasan pengisian pasar lain wajib diisi.',
            'alasan.min'         => 'Alasan minimal 5 karakter agar jelas di log audit.',
        ]);

        $pasar = Market::aktif()->findOrFail($data['market_id']);
        $alasan = trim($data['alasan']);

        session([
            'bantuan_pasar' => [
                'market_id'     => (int) $pasar->id,
                'market_nama'   => $pasar->nama,
                'jenis'         => $pasar->jenis,
                'alasan'        => $alasan,
                'berakhir_pada' => time() + (30 * 60), // Berlaku sementara 30 menit
            ],
            'jenis' => $pasar->jenis,
        ]);

        ActivityLog::catat(
            'izin_bantuan_pasar',
            "Enumerator '{$user->username}' mengaktifkan Mode Bantuan untuk pasar '{$pasar->nama}' ({$pasar->jenis}). Alasan: {$alasan}",
            $user->id
        );

        return back()->with('ok', "Mode Bantuan aktif untuk {$pasar->nama} selama 30 menit. Semua input akan tercatat di Log Aktivitas.");
    }

    public function deactivate(Request $request)
    {
        $user = $request->user();
        $bantuan = session('bantuan_pasar');

        if ($bantuan && $user) {
            ActivityLog::catat(
                'akhiri_bantuan_pasar',
                "Enumerator '{$user->username}' mengakhiri Mode Bantuan untuk pasar '{$bantuan['market_nama']}'.",
                $user->id
            );
        }

        session()->forget('bantuan_pasar');

        // Kembalikan mode jenis ke jenis pasar utama enumerator
        if ($user && $user->role === 'enumerator') {
            $jenisUtama = $user->allowedJenis();
            if (! empty($jenisUtama)) {
                session(['jenis' => $jenisUtama[0]]);
            }
        }

        return back()->with('ok', 'Mode Bantuan pasar lain telah diakhiri.');
    }
}
