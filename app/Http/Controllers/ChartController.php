<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Services\PriceSeriesService;
use Illuminate\Http\Request;

class ChartController extends Controller
{
    public function index(Request $request, PriceSeriesService $series)
    {
        $user = auth()->user();
        $tanpaPasar = $user->role === 'enumerator' && ! $user->market_id;
        $jedaMaks = (int) config('harpa.jeda_maks_hari', 3);

        if ($tanpaPasar) {
            return view('grafik.index', [
                'jenis'       => session('jenis', 'konsumen'),
                'tanpaPasar'  => true,
                'markets'     => collect(),
                'commodities' => collect(),
                'marketId'    => 0,
                'commodityId' => 0,
                'komoditas'   => null,
                'skala'       => 'harian',
                'dari'        => null,
                'sampai'      => null,
                'ambang'      => null,
                'jedaMaks'    => $jedaMaks,
                'baris'       => [],
                'labels'      => [],
                'nilai'       => [],
                'tanda'       => [],
                'jumlahTanda' => 0,
            ]);
        }

        // Enumerator selalu terkunci pada jenis pasarnya
        $jenis = ($user->role === 'enumerator' && $user->market)
            ? $user->market->jenis
            : session('jenis', 'konsumen');

        $markets = Market::aktif()->where('jenis', $jenis)
            ->when($user->role === 'enumerator' && $user->market_id, fn ($q) => $q->where('id', $user->market_id))
            ->orderBy('nama')->get();

        $commodities = Commodity::aktif()->untukJenis($jenis)->orderBy('nama')->get();

        // Fallback otomatis bila parameter query string berada di luar daftar yang diizinkan
        $marketId = (int) $request->input('market_id');
        if (! $markets->contains('id', $marketId)) {
            $marketId = (int) $markets->first()?->id;
        }

        $commodityId = (int) $request->input('commodity_id');
        if (! $commodities->contains('id', $commodityId)) {
            $commodityId = (int) ($commodities->firstWhere('dipantau', true)?->id ?? $commodities->first()?->id);
        }

        $skala = in_array($request->input('skala'), ['harian', 'mingguan', 'bulanan'], true)
            ? $request->input('skala') : 'harian';

        $komoditas = $commodities->firstWhere('id', $commodityId);
        $ambang    = $series->ambangKomoditas($komoditas);

        $baris  = [];
        $dari   = $request->input('dari');
        $sampai = $request->input('sampai');

        if ($marketId && $commodityId) {
            $query = Price::where('jenis', $jenis)
                ->where('market_id', $marketId)
                ->where('commodity_id', $commodityId);

            $batas  = (clone $query)->selectRaw('MIN(tanggal) as awal, MAX(tanggal) as akhir')->first();
            $dari   = $dari ?: ($batas?->awal ? substr((string) $batas->awal, 0, 10) : null);
            $sampai = $sampai ?: ($batas?->akhir ? substr((string) $batas->akhir, 0, 10) : null);

            $data = $query
                ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
                ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
                ->orderBy('tanggal')
                ->get(['tanggal', 'harga']);

            $baris = $series->agregasi($data, $skala, $ambang, $jedaMaks);
        }

        return view('grafik.index', [
            'jenis'       => $jenis,
            'tanpaPasar'  => false,
            'markets'     => $markets,
            'commodities' => $commodities,
            'marketId'    => $marketId,
            'commodityId' => $commodityId,
            'komoditas'   => $komoditas,
            'skala'       => $skala,
            'dari'        => $dari,
            'sampai'      => $sampai,
            'ambang'      => $ambang,
            'jedaMaks'    => $jedaMaks,
            'baris'       => $baris,
            'labels'      => array_column($baris, 'label'),
            'nilai'       => array_column($baris, 'rata'),
            'tanda'       => array_column($baris, 'tanda'),
            'jumlahTanda' => collect($baris)->whereNotNull('tanda')->count(),
        ]);
    }
}
