<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\PriceAlert;
use App\Support\InputSanitizer;
use Illuminate\Http\Request;

class ComparisonController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $allowedMarketIds = $user->role === 'enumerator' ? $user->allowedMarketIds() : null;
        $tanpaPasar = $user->role === 'enumerator' && empty($allowedMarketIds);

        if ($tanpaPasar) {
            return view('perbandingan.index', [
                'jenis'            => session('jenis', 'konsumen'),
                'tanpaPasar'       => true,
                'markets'          => collect(),
                'commodities'      => collect(),
                'marketId'         => null,
                'commodityId'      => null,
                'dari'             => null,
                'sampai'           => null,
                'ringkasan'        => [],
                'rincian'          => [],
                'kesesuaianPasar'  => [],
                'tampilKesesuaian' => false,
            ]);
        }

        $allowedJenis = $user->role === 'enumerator' ? $user->allowedJenis() : [];
        $jenis = ($user->role === 'enumerator' && count($allowedJenis) === 1)
            ? $allowedJenis[0]
            : session('jenis', $allowedJenis[0] ?? 'konsumen');

        $markets = Market::aktif()->where('jenis', $jenis)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('id', $allowedMarketIds))
            ->orderBy('nama')->get();

        $commodities = Commodity::aktif()->untukJenis($jenis)->where('dipantau', true)->orderBy('nama')->get();

        $marketId = ($request->filled('market_id') && $markets->contains('id', (int) $request->input('market_id')))
            ? (int) $request->input('market_id')
            : (($user->role === 'enumerator' && $markets->count() === 1) ? (int) $markets->first()->id : null);

        $commodityId = $request->filled('commodity_id') && $commodities->contains('id', (int) $request->input('commodity_id'))
            ? (int) $request->input('commodity_id')
            : null;

        $dari   = InputSanitizer::tanggal($request->input('dari'));
        $sampai = InputSanitizer::tanggal($request->input('sampai'));

        $alerts = PriceAlert::with(['commodity', 'market'])
            ->where('jenis', $jenis)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('market_id', $allowedMarketIds))
            ->when($marketId, fn ($q) => $q->where('market_id', $marketId))
            ->when($commodityId, fn ($q) => $q->where('commodity_id', $commodityId))
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->orderBy('tanggal', 'desc')
            ->get();

        // 1) Tabel Rincian per (tanggal, commodity_id, market_id) berdampingan antar metode
        $rincianMap = [];
        foreach ($alerts as $a) {
            $tgl = $a->tanggal->format('Y-m-d');
            $k = $tgl.'|'.$a->commodity_id.'|'.$a->market_id;
            if (! isset($rincianMap[$k])) {
                $rincianMap[$k] = [
                    'tanggal'          => $tgl,
                    'tanggal_label'    => $a->tanggal->format('d-m-Y'),
                    'commodity_id'     => $a->commodity_id,
                    'commodity_nama'   => $a->commodity?->nama ?? '-',
                    'market_id'        => $a->market_id,
                    'market_nama'      => $a->market?->nama ?? '-',
                    'persen'           => null,
                    'zscore'           => null,
                    'isolation_forest' => null,
                ];
            }
            $rincianMap[$k][$a->metode] = [
                'nilai'   => $a->nilai,
                'tingkat' => $a->tingkat,
            ];
        }

        $rincian = [];
        foreach ($rincianMap as $item) {
            $item['jumlah_metode'] = ($item['persen'] ? 1 : 0)
                + ($item['zscore'] ? 1 : 0)
                + ($item['isolation_forest'] ? 1 : 0);
            $rincian[] = $item;
        }
        usort($rincian, fn ($a, $b) => strcmp($b['tanggal'], $a['tanggal']));

        // 2) Tabel Ringkasan per (commodity_id, market_id) lengkap dengan irisan 2 & 3 metode
        $ringkasanMap = [];
        foreach ($rincian as $r) {
            $k = $r['commodity_id'].'|'.$r['market_id'];
            if (! isset($ringkasanMap[$k])) {
                $ringkasanMap[$k] = [
                    'commodity_nama' => $r['commodity_nama'],
                    'market_nama'    => $r['market_nama'],
                    'persen'         => 0,
                    'zscore'         => 0,
                    'iforest'        => 0,
                    'p_z'            => 0,
                    'p_if'           => 0,
                    'z_if'           => 0,
                    'ketiganya'      => 0,
                ];
            }

            $p  = $r['persen'] !== null;
            $z  = $r['zscore'] !== null;
            $if = $r['isolation_forest'] !== null;

            if ($p) {
                $ringkasanMap[$k]['persen']++;
            }
            if ($z) {
                $ringkasanMap[$k]['zscore']++;
            }
            if ($if) {
                $ringkasanMap[$k]['iforest']++;
            }
            if ($p && $z) {
                $ringkasanMap[$k]['p_z']++;
            }
            if ($p && $if) {
                $ringkasanMap[$k]['p_if']++;
            }
            if ($z && $if) {
                $ringkasanMap[$k]['z_if']++;
            }
            if ($p && $z && $if) {
                $ringkasanMap[$k]['ketiganya']++;
            }
        }
        $ringkasan = array_values($ringkasanMap);

        // 3) Khusus mode konsumen saat melihat semua pasar konsumen: Kesesuaian Antar Pasar Konsumen
        // Indikator informasi saja; seri harga kedua pasar tetap tidak pernah digabungkan.
        $tampilKesesuaian = $jenis === 'konsumen' && $marketId === null && $markets->count() >= 2;
        $kesesuaianPasar = [];

        if ($tampilKesesuaian) {
            $pasarIdsKonsumen = $markets->pluck('id')->all();
            $perKomoditasTanggal = [];

            foreach ($rincian as $r) {
                $perKomoditasTanggal[$r['commodity_id']]['nama'] = $r['commodity_nama'];
                $perKomoditasTanggal[$r['commodity_id']]['tanggal'][$r['tanggal']][$r['market_id']] = true;
            }

            foreach ($perKomoditasTanggal as $info) {
                $totalTanggalDitandai = count($info['tanggal']);
                $samaDiKeduaPasar = 0;

                foreach ($info['tanggal'] as $pasarSet) {
                    $cocok = 0;
                    foreach ($pasarIdsKonsumen as $pid) {
                        if (isset($pasarSet[$pid])) {
                            $cocok++;
                        }
                    }
                    if ($cocok >= 2) {
                        $samaDiKeduaPasar++;
                    }
                }

                $kesesuaianPasar[] = [
                    'commodity_nama'         => $info['nama'],
                    'tanggal_kedua_pasar'    => $samaDiKeduaPasar,
                    'total_tanggal_ditandai' => $totalTanggalDitandai,
                ];
            }
        }

        return view('perbandingan.index', [
            'jenis'            => $jenis,
            'tanpaPasar'       => false,
            'markets'          => $markets,
            'commodities'      => $commodities,
            'marketId'         => $marketId,
            'commodityId'      => $commodityId,
            'dari'             => $dari,
            'sampai'           => $sampai,
            'ringkasan'        => $ringkasan,
            'rincian'          => $rincian,
            'kesesuaianPasar'  => $kesesuaianPasar,
            'tampilKesesuaian' => $tampilKesesuaian,
        ]);
    }
}
