<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use Illuminate\Http\Request;

class ChartController extends Controller
{
    private const BULAN = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public function index(Request $request)
    {
        $jenis = session('jenis', 'konsumen');
        $user  = auth()->user();

        $markets = Market::aktif()->where('jenis', $jenis)
            ->when($user->role === 'enumerator' && $user->market_id, fn ($q) => $q->where('id', $user->market_id))
            ->orderBy('nama')->get();

        $commodities = Commodity::aktif()->untukJenis($jenis)->orderBy('nama')->get();

        // Pilihan harus termasuk daftar yang diizinkan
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
        $ambang    = $komoditas
            ? (float) config('harpa.ambang.'.$komoditas->nama, config('harpa.ambang_default'))
            : 0;

        $query = Price::where('jenis', $jenis)
            ->where('market_id', $marketId)
            ->where('commodity_id', $commodityId);

        $batas  = (clone $query)->selectRaw('MIN(tanggal) as awal, MAX(tanggal) as akhir')->first();
        $dari   = $request->input('dari') ?: $batas?->awal;
        $sampai = $request->input('sampai') ?: $batas?->akhir;

        $data = $query
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->orderBy('tanggal')
            ->get(['tanggal', 'harga']);

        // Kelompokkan per hari, per minggu dalam bulan (tgl 1-7 = minggu 1, dst), atau per bulan
        $kelompok = $data->groupBy(function ($p) use ($skala) {
            $t = $p->tanggal;

            return match ($skala) {
                'harian'   => $t->format('Y-m-d'),
                'mingguan' => $t->format('Y-m').'-'.(int) ceil($t->day / 7),
                'bulanan'  => $t->format('Y-m'),
            };
        });

        $baris = [];
        $prev  = null;

        foreach ($kelompok as $items) {
            $t    = $items->first()->tanggal;
            $rata = round($items->avg('harga'));

            $label = match ($skala) {
                'harian'   => $t->format('d-m-Y'),
                'mingguan' => 'Mgg '.(int) ceil($t->day / 7).' '.self::BULAN[$t->month].' '.$t->year,
                'bulanan'  => self::BULAN[$t->month].' '.$t->year,
            };

            // Perubahan dibandingkan periode sebelumnya yang punya data
            $ubah  = $prev ? round(($rata - $prev) / $prev * 100, 1) : null;
            $tanda = ($ubah !== null && $ambang > 0 && abs($ubah) >= $ambang)
                ? ($ubah > 0 ? 'naik' : 'turun') : null;

            $baris[] = ['label' => $label, 'rata' => $rata, 'ubah' => $ubah, 'tanda' => $tanda];
            $prev    = $rata;
        }

        return view('grafik.index', [
            'jenis'        => $jenis,
            'markets'      => $markets,
            'commodities'  => $commodities,
            'marketId'     => $marketId,
            'commodityId'  => $commodityId,
            'komoditas'    => $komoditas,
            'skala'        => $skala,
            'dari'         => $dari,
            'sampai'       => $sampai,
            'ambang'       => $ambang,
            'baris'        => $baris,
            'labels'       => array_column($baris, 'label'),
            'nilai'        => array_column($baris, 'rata'),
            'tanda'        => array_column($baris, 'tanda'),
            'jumlahTanda'  => collect($baris)->whereNotNull('tanda')->count(),
        ]);
    }
}
