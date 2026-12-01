<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\StockRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockRecordController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $jenis = ($user->role === 'enumerator' && $user->market)
            ? $user->market->jenis
            : session('jenis', 'konsumen');

        $bulan = (string) $request->input('bulan');
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        // Komoditas stok yang diaktifkan admin (fallback ke komoditas produsen jika belum ada yang ditandai)
        $komoditasStok = Commodity::aktif()->where('untuk_stok', true)->orderBy('nama')->get();
        if ($komoditasStok->isEmpty()) {
            $komoditasStok = Commodity::aktif()->where('untuk_produsen', true)->orderBy('nama')->get();
        }

        $semuaKomoditas = $user->isAdmin()
            ? Commodity::aktif()->orderBy('nama')->get()
            : collect();

        $records = StockRecord::with('user')
            ->where('bulan', $bulan)
            ->get()
            ->keyBy('commodity_id');

        // Riwayat stok akhir bulan-bulan sebelumnya (#43)
        $riwayatStok = StockRecord::with(['commodity', 'user'])
            ->orderBy('bulan', 'desc')
            ->orderBy('commodity_id')
            ->limit(50)
            ->get();

        $bolehInput = $jenis === 'produsen'
            && ($user->role === 'admin' || ($user->role === 'enumerator' && $user->market?->jenis === 'produsen'));

        return view('stok.index', [
            'jenis'          => $jenis,
            'bulan'          => $bulan,
            'komoditasStok'  => $komoditasStok,
            'semuaKomoditas' => $semuaKomoditas,
            'records'        => $records,
            'riwayatStok'    => $riwayatStok,
            'bolehInput'     => $bolehInput,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'enumerator' && $user->market?->jenis !== 'produsen') {
            abort(403, 'Pencatatan stok akhir bulan hanya tersedia untuk mode Produsen.');
        }

        $data = $request->validate([
            'bulan'            => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'stok'             => ['required', 'array'],
            'stok.*.jumlah'    => ['nullable', 'numeric', 'min:0'],
            'stok.*.satuan'    => ['nullable', 'string', 'max:30'],
            'stok.*.catatan'   => ['nullable', 'string', 'max:500'],
        ]);

        $tersimpan = 0;

        DB::transaction(function () use ($data, $user, &$tersimpan) {
            foreach ($data['stok'] as $commodityId => $item) {
                if (! isset($item['jumlah']) || $item['jumlah'] === '' || $item['jumlah'] === null) {
                    continue;
                }

                $komoditas = Commodity::find((int) $commodityId);
                if (! $komoditas) {
                    continue;
                }

                StockRecord::updateOrCreate(
                    [
                        'bulan'        => $data['bulan'],
                        'commodity_id' => $komoditas->id,
                    ],
                    [
                        'jumlah'  => round((float) $item['jumlah'], 2),
                        'satuan'  => trim((string) ($item['satuan'] ?? '')) ?: $komoditas->satuan,
                        'catatan' => trim((string) ($item['catatan'] ?? '')) ?: null,
                        'user_id' => $user->id,
                    ]
                );
                $tersimpan++;
            }
        });

        return redirect()->route('stok.index', ['bulan' => $data['bulan']])
            ->with('ok', "{$tersimpan} catatan stok akhir bulan berhasil disimpan.");
    }

    public function updateCommodities(Request $request)
    {
        $ids = array_map('intval', (array) $request->input('commodity_ids', []));

        DB::transaction(function () use ($ids) {
            Commodity::query()->update(['untuk_stok' => false]);
            if (! empty($ids)) {
                Commodity::whereIn('id', $ids)->update(['untuk_stok' => true]);
            }
        });

        return redirect()->route('stok.index')
            ->with('ok', 'Daftar komoditas stok akhir bulan berhasil diperbarui.');
    }
}
