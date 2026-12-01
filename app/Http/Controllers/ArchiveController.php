<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use Illuminate\Http\Request;

class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $tanpaPasar = $user->role === 'enumerator' && ! $user->market_id;

        if ($tanpaPasar) {
            return view('arsip.index', [
                'jenis'       => session('jenis', 'konsumen'),
                'tanpaPasar'  => true,
                'markets'     => collect(),
                'commodities' => collect(),
                'marketId'    => null,
                'commodityId' => null,
                'sumber'      => 'semua',
                'dari'        => null,
                'sampai'      => null,
                'cari'        => '',
                'prices'      => null,
            ]);
        }

        $jenis = ($user->role === 'enumerator' && $user->market)
            ? $user->market->jenis
            : session('jenis', 'konsumen');

        $markets = Market::aktif()->where('jenis', $jenis)
            ->when($user->role === 'enumerator' && $user->market_id, fn ($q) => $q->where('id', $user->market_id))
            ->orderBy('nama')->get();

        $commodities = Commodity::aktif()->untukJenis($jenis)->orderBy('nama')->get();

        $marketId = $user->role === 'enumerator'
            ? (int) $user->market_id
            : ($request->filled('market_id') && $markets->contains('id', (int) $request->input('market_id'))
                ? (int) $request->input('market_id')
                : null);

        $commodityId = $request->filled('commodity_id') && $commodities->contains('id', (int) $request->input('commodity_id'))
            ? (int) $request->input('commodity_id')
            : null;

        $sumber = in_array($request->input('sumber'), ['impor', 'manual'], true)
            ? $request->input('sumber')
            : 'semua';

        $dari   = $request->input('dari');
        $sampai = $request->input('sampai');
        $cari   = trim((string) $request->input('cari', ''));

        $prices = Price::with(['commodity', 'market'])
            ->where('jenis', $jenis)
            ->when($marketId, fn ($q) => $q->where('market_id', $marketId))
            ->when($commodityId, fn ($q) => $q->where('commodity_id', $commodityId))
            ->when($sumber !== 'semua', fn ($q) => $q->where('sumber', $sumber))
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->whereHas('commodity', fn ($c) => $c->where('nama', 'like', "%{$cari}%"))
                        ->orWhereHas('market', fn ($m) => $m->where('nama', 'like', "%{$cari}%"));
                });
            })
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('arsip.index', [
            'jenis'       => $jenis,
            'tanpaPasar'  => false,
            'markets'     => $markets,
            'commodities' => $commodities,
            'marketId'    => $marketId,
            'commodityId' => $commodityId,
            'sumber'      => $sumber,
            'dari'        => $dari,
            'sampai'      => $sampai,
            'cari'        => $cari,
            'prices'      => $prices,
        ]);
    }
}
