<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\PriceAlert;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $tanpaPasar = $user->role === 'enumerator' && ! $user->market_id;

        if ($tanpaPasar) {
            return view('peringatan.index', [
                'jenis'       => session('jenis', 'konsumen'),
                'tanpaPasar'  => true,
                'markets'     => collect(),
                'commodities' => collect(),
                'marketId'    => null,
                'commodityId' => null,
                'metode'      => 'semua',
                'tingkat'     => 'semua',
                'dari'        => null,
                'sampai'      => null,
                'alerts'      => null,
            ]);
        }

        $jenis = ($user->role === 'enumerator' && $user->market)
            ? $user->market->jenis
            : session('jenis', 'konsumen');

        $markets = Market::aktif()->where('jenis', $jenis)
            ->when($user->role === 'enumerator' && $user->market_id, fn ($q) => $q->where('id', $user->market_id))
            ->orderBy('nama')->get();

        $commodities = Commodity::aktif()->untukJenis($jenis)->where('dipantau', true)->orderBy('nama')->get();

        // Enumerator selalu terkunci ke pasarnya sendiri
        $marketId = $user->role === 'enumerator'
            ? (int) $user->market_id
            : ($request->filled('market_id') && $markets->contains('id', (int) $request->input('market_id'))
                ? (int) $request->input('market_id')
                : null);

        $commodityId = $request->filled('commodity_id') && $commodities->contains('id', (int) $request->input('commodity_id'))
            ? (int) $request->input('commodity_id')
            : null;

        $metode = in_array($request->input('metode'), ['persen', 'zscore', 'isolation_forest'], true)
            ? $request->input('metode')
            : 'semua';

        $tingkat = in_array($request->input('tingkat'), ['sedang', 'tinggi'], true)
            ? $request->input('tingkat')
            : 'semua';

        $dari   = $request->input('dari');
        $sampai = $request->input('sampai');

        $alerts = PriceAlert::with(['commodity', 'market'])
            ->where('jenis', $jenis)
            ->when($marketId, fn ($q) => $q->where('market_id', $marketId))
            ->when($commodityId, fn ($q) => $q->where('commodity_id', $commodityId))
            ->when($metode !== 'semua', fn ($q) => $q->where('metode', $metode))
            ->when($tingkat !== 'semua', fn ($q) => $q->where('tingkat', $tingkat))
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('peringatan.index', [
            'jenis'       => $jenis,
            'tanpaPasar'  => false,
            'markets'     => $markets,
            'commodities' => $commodities,
            'marketId'    => $marketId,
            'commodityId' => $commodityId,
            'metode'      => $metode,
            'tingkat'     => $tingkat,
            'dari'        => $dari,
            'sampai'      => $sampai,
            'alerts'      => $alerts,
        ]);
    }
}
