<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Services\GejolakService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ManualPriceController extends Controller
{
    public function create(Request $request)
    {
        $user = auth()->user();
        $tanpaPasar = $user->role === 'enumerator' && ! $user->market_id;

        if ($tanpaPasar) {
            return view('harga-manual.create', [
                'jenis'       => session('jenis', 'konsumen'),
                'tanpaPasar'  => true,
                'markets'     => collect(),
                'commodities' => collect(),
                'marketId'    => 0,
                'tanggal'     => now()->format('Y-m-d'),
                'existing'    => collect(),
            ]);
        }

        $jenis = ($user->role === 'enumerator' && $user->market)
            ? $user->market->jenis
            : session('jenis', 'konsumen');

        $markets = Market::aktif()->where('jenis', $jenis)
            ->when($user->role === 'enumerator' && $user->market_id, fn ($q) => $q->where('id', $user->market_id))
            ->orderBy('nama')->get();

        $marketId = (int) $request->input('market_id');
        if (! $markets->contains('id', $marketId)) {
            $marketId = (int) $markets->first()?->id;
        }

        $tanggalInput = trim((string) $request->input('tanggal', ''));
        $tanggal = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalInput) && strtotime($tanggalInput) !== false)
            ? $tanggalInput
            : now()->format('Y-m-d');
        $commodities = Commodity::aktif()->untukJenis($jenis)->orderBy('nama')->get();

        // Muat harga yang sudah ada pada tanggal & pasar terpilih agar mudah diperbarui
        $existing = $marketId
            ? Price::where('jenis', $jenis)
                ->where('market_id', $marketId)
                ->whereDate('tanggal', $tanggal)
                ->pluck('harga', 'commodity_id')
            : collect();

        return view('harga-manual.create', [
            'jenis'       => $jenis,
            'tanpaPasar'  => false,
            'markets'     => $markets,
            'commodities' => $commodities,
            'marketId'    => $marketId,
            'tanggal'     => $tanggal,
            'existing'    => $existing,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'enumerator') {
            if (! $user->market_id) {
                return back()->withErrors(['market_id' => 'Akun belum memiliki pasar. Hubungi admin.']);
            }
            $pasarUser = Market::findOrFail($user->market_id);
            if ($request->filled('market_id') && (int) $request->input('market_id') !== (int) $pasarUser->id) {
                abort(403, 'Anda tidak diizinkan menginput harga untuk pasar lain.');
            }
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
            'harga'     => ['required', 'array'],
            'harga.*'   => ['nullable', 'numeric', 'min:0'],
        ]);

        $pasar = Market::findOrFail($data['market_id']);
        if ($pasar->jenis !== $data['jenis']) {
            return back()->withErrors(['market_id' => 'Pasar tidak sesuai dengan jenis harga.'])->withInput();
        }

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
                ['harga', 'sumber', 'import_id', 'updated_at']
            );
        });

        // Sinkronkan deteksi gejolak tanpa menggagalkan penyimpanan manual
        try {
            app(GejolakService::class)->deteksi('semua', $data['jenis'], (int) $data['market_id']);
        } catch (\Throwable $e) {
            Log::warning('Deteksi gejolak gagal setelah input manual: '.$e->getMessage());
        }

        ActivityLog::catat('input_manual', 'Simpan '.count($payload)." harga manual ({$data['jenis']}, tanggal {$data['tanggal']}).");

        return redirect()->route('harga-manual.create', [
            'market_id' => $data['market_id'],
            'tanggal'   => $data['tanggal'],
        ])->with('ok', count($payload).' harga manual berhasil disimpan.');
    }
}
