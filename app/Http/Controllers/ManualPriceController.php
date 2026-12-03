<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Services\GejolakService;
use App\Support\InputSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ManualPriceController extends Controller
{
    public function create(Request $request)
    {
        $user = auth()->user();
        $allowedMarketIds = $user->role === 'enumerator' ? $user->allowedMarketIds() : null;
        $tanpaPasar = $user->role === 'enumerator' && empty($allowedMarketIds);

        if ($tanpaPasar) {
            return view('harga-manual.create', [
                'jenis'       => session('jenis', 'konsumen'),
                'tanpaPasar'  => true,
                'markets'     => collect(),
                'commodities' => collect(),
                'marketId'    => 0,
                'tanggal'     => now()->format('Y-m-d'),
                'existing'    => collect(),
                'existingToko' => null,
                'daftarToko'  => collect(),
                'terakhir'    => [],
            ]);
        }

        $allowedJenis = $user->role === 'enumerator' ? $user->allowedJenis() : [];
        $jenis = ($user->role === 'enumerator' && count($allowedJenis) === 1)
            ? $allowedJenis[0]
            : session('jenis', $allowedJenis[0] ?? 'konsumen');

        $markets = Market::aktif()->where('jenis', $jenis)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('id', $allowedMarketIds))
            ->orderBy('nama')->get();

        $marketId = (int) $request->input('market_id');
        if (! $markets->contains('id', $marketId)) {
            $marketId = (int) $markets->first()?->id;
        }

        $tanggal = InputSanitizer::tanggal($request->input('tanggal')) ?: now()->format('Y-m-d');
        $commodities = Commodity::aktif()->untukJenis($jenis)->orderBy('nama')->get();

        // Muat harga & nama toko yang sudah ada pada tanggal & pasar terpilih
        $existingRows = $marketId
            ? Price::where('jenis', $jenis)
                ->where('market_id', $marketId)
                ->whereDate('tanggal', $tanggal)
                ->get(['commodity_id', 'harga', 'nama_toko'])
            : collect();

        $existing = $existingRows->pluck('harga', 'commodity_id');
        $existingToko = $existingRows->pluck('nama_toko')->filter()->first();

        // Saran nama toko yang pernah dipakai pada pasar ini (autocomplete)
        $daftarToko = $marketId
            ? Price::where('market_id', $marketId)
                ->whereNotNull('nama_toko')
                ->where('nama_toko', '!=', '')
                ->distinct()
                ->orderBy('nama_toko')
                ->limit(50)
                ->pluck('nama_toko')
            : collect();

        // Muat harga terakhir sebelum tanggal terpilih sebagai referensi & tombol salin cepat
        $terakhir = [];
        if ($marketId) {
            $riwayatTerakhir = Price::where('jenis', $jenis)
                ->where('market_id', $marketId)
                ->whereDate('tanggal', '<', $tanggal)
                ->orderBy('tanggal', 'desc')
                ->orderBy('id', 'desc')
                ->get(['commodity_id', 'harga', 'tanggal'])
                ->unique('commodity_id');

            foreach ($riwayatTerakhir as $r) {
                $terakhir[$r->commodity_id] = [
                    'harga'   => (float) $r->harga,
                    'tanggal' => $r->tanggal->format('d-m-Y'),
                ];
            }
        }

        return view('harga-manual.create', [
            'jenis'        => $jenis,
            'tanpaPasar'   => false,
            'markets'      => $markets,
            'commodities'  => $commodities,
            'marketId'     => $marketId,
            'tanggal'      => $tanggal,
            'existing'     => $existing,
            'existingToko' => $existingToko,
            'daftarToko'   => $daftarToko,
            'terakhir'     => $terakhir,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'enumerator') {
            $allowedIds = $user->allowedMarketIds();
            if (empty($allowedIds)) {
                return back()->withErrors(['market_id' => 'Akun belum memiliki pasar. Hubungi admin.']);
            }
            $reqMarketId = $request->filled('market_id') ? (int) $request->input('market_id') : $allowedIds[0];
            if (! in_array($reqMarketId, $allowedIds, true)) {
                abort(403, 'Anda tidak diizinkan menginput harga untuk pasar lain.');
            }
            $pasarUser = Market::findOrFail($reqMarketId);
            if ($request->filled('jenis') && $request->input('jenis') !== $pasarUser->jenis) {
                abort(403, 'Anda tidak diizinkan menginput harga untuk jenis lain.');
            }
            $request->merge([
                'market_id' => $pasarUser->id,
                'jenis'     => $pasarUser->jenis,
            ]);
        }

        $data = $request->validate([
            'jenis'     => ['required', 'in:produsen,konsumen'],
            'market_id' => ['required', 'exists:markets,id'],
            'tanggal'   => ['required', 'date'],
            'nama_toko' => ['nullable', 'string', 'max:120'],
            'harga'     => ['required', 'array'],
            'harga.*'   => ['nullable', 'numeric', 'min:0'],
        ]);

        $pasar = Market::findOrFail($data['market_id']);
        if ($pasar->jenis !== $data['jenis']) {
            return back()->withErrors(['market_id' => 'Pasar tidak sesuai dengan jenis harga.'])->withInput();
        }

        // Normalisasi nama toko (hapus spasi ganda & seragamkan Title Case agar tidak pecah karena huruf kapital)
        $namaTokoRaw = trim(preg_replace('/\s+/', ' ', (string) ($data['nama_toko'] ?? '')));
        $namaToko = $namaTokoRaw !== '' ? mb_convert_case($namaTokoRaw, MB_CASE_TITLE, 'UTF-8') : null;

        $validCommodityIds = Commodity::aktif()->untukJenis($data['jenis'])->pluck('id')->all();
        $now = now();
        $payload = [];

        foreach ($data['harga'] as $commodityId => $nilai) {
            if ($nilai === null || $nilai === '' || (float) $nilai <= 0) {
                continue;
            }
            if (! in_array((int) $commodityId, $validCommodityIds, true)) {
                continue;
            }

            $payload[] = [
                'tanggal'      => $data['tanggal'],
                'commodity_id' => (int) $commodityId,
                'jenis'        => $data['jenis'],
                'market_id'    => (int) $data['market_id'],
                'nama_toko'    => $namaToko,
                'harga'        => round((float) $nilai, 2),
                'sumber'       => 'manual',
                'import_id'    => null,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if (empty($payload)) {
            return back()->withErrors(['harga' => 'Isi minimal satu harga komoditas (> 0).'])->withInput();
        }

        DB::transaction(function () use ($payload) {
            Price::upsert(
                $payload,
                ['tanggal', 'commodity_id', 'jenis', 'market_id'],
                ['nama_toko', 'harga', 'sumber', 'import_id', 'updated_at']
            );
        });

        // Sinkronkan deteksi gejolak tanpa menggagalkan penyimpanan manual
        try {
            app(GejolakService::class)->deteksi('semua', $data['jenis'], (int) $data['market_id']);
        } catch (\Throwable $e) {
            Log::warning('Deteksi gejolak gagal setelah input manual: '.$e->getMessage());
        }

        $infoToko = $namaToko ? ", toko {$namaToko}" : '';
        ActivityLog::catat('input_manual', 'Simpan '.count($payload)." harga manual ({$data['jenis']}, tanggal {$data['tanggal']}{$infoToko}).");

        return redirect()->route('harga-manual.create', [
            'market_id' => $data['market_id'],
            'tanggal'   => $data['tanggal'],
        ])->with('ok', count($payload).' harga manual berhasil disimpan.');
    }
}
