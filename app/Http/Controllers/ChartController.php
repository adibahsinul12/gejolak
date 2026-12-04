<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Services\PriceSeriesService;
use App\Support\InputSanitizer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChartController extends Controller
{
    public function index(Request $request, PriceSeriesService $series)
    {
        $user = auth()->user();
        $allowedMarketIds = $user->role === 'enumerator' ? $user->allowedMarketIds() : null;
        $tanpaPasar = $user->role === 'enumerator' && empty($allowedMarketIds);
        $jedaMaks = (int) config('harpa.jeda_maks_hari', 3);

        if ($tanpaPasar) {
            return view('grafik.index', [
                'jenis'           => session('jenis', 'konsumen'),
                'tanpaPasar'      => true,
                'markets'         => collect(),
                'commodities'     => collect(),
                'marketId'        => 0,
                'bandingPasar'    => false,
                'datasetsBanding' => [],
                'barisBanding'    => [],
                'commodityId'     => 0,
                'komoditas'       => null,
                'skala'           => 'harian',
                'dari'            => null,
                'sampai'          => null,
                'ambang'          => null,
                'jedaMaks'        => $jedaMaks,
                'acuanPerwali'    => null,
                'baris'           => [],
                'labels'          => [],
                'nilai'           => [],
                'tanda'           => [],
                'jumlahTanda'     => 0,
            ]);
        }

        // Enumerator dibatasi pada jenis dan daftar pasar yang ditugaskan kepadanya
        $allowedJenis = $user->role === 'enumerator' ? $user->allowedJenis() : [];
        $jenis = ($user->role === 'enumerator' && count($allowedJenis) === 1)
            ? $allowedJenis[0]
            : session('jenis', $allowedJenis[0] ?? 'konsumen');

        $markets = Market::aktif()->where('jenis', $jenis)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('id', $allowedMarketIds))
            ->orderBy('nama')->get();

        $commodities = Commodity::aktif()->untukJenis($jenis)->orderBy('nama')->get();

        // Mode perbandingan 2 pasar dalam satu grafik (#34 & #39) khusus konsumen untuk admin/pimpinan
        $bisaBanding = $jenis === 'konsumen' && $user->role !== 'enumerator' && $markets->count() >= 2;
        $bandingPasar = $bisaBanding && $request->input('market_id') === 'semua';

        // Fallback otomatis bila parameter query string berada di luar daftar yang diizinkan
        $marketId = $bandingPasar ? 'semua' : (int) $request->input('market_id');
        if (! $bandingPasar && ! $markets->contains('id', $marketId)) {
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

        $baris           = [];
        $datasetsBanding = [];
        $barisBanding    = [];
        $labelsBanding   = [];
        $dari            = InputSanitizer::tanggal($request->input('dari'));
        $sampai          = InputSanitizer::tanggal($request->input('sampai'));

        if ($bandingPasar && $commodityId) {
            // Hitung seri & gejolak terpisah untuk setiap pasar (tidak menggabungkan seri harga untuk deteksi)
            $queryAll = Price::where('jenis', $jenis)
                ->whereIn('market_id', $markets->pluck('id')->all())
                ->where('commodity_id', $commodityId);

            $batas  = (clone $queryAll)->selectRaw('MIN(tanggal) as awal, MAX(tanggal) as akhir')->first();
            $dari   = $dari ?: ($batas?->awal ? substr((string) $batas->awal, 0, 10) : null);
            $sampai = $sampai ?: ($batas?->akhir ? substr((string) $batas->akhir, 0, 10) : null);

            $semuaData = $queryAll
                ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
                ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
                ->orderBy('tanggal')
                ->get(['market_id', 'tanggal', 'harga'])
                ->groupBy('market_id');

            $seriPerPasar = [];
            $sumbuMap = []; // sort_key => label

            foreach ($markets as $m) {
                $agregat = $series->agregasi($semuaData->get($m->id, collect()), $skala, $ambang, $jedaMaks);
                $byLabel = [];
                foreach ($agregat as $b) {
                    $byLabel[$b['label']] = $b;
                    if (! isset($sumbuMap[$b['label']])) {
                        $sumbuMap[$b['label']] = $b['tanggal'];
                    }
                }
                $seriPerPasar[$m->id] = $byLabel;
            }

            // Urutkan sumbu X secara kronologis berdasarkan tanggal pertama tiap periode
            asort($sumbuMap);
            $labelsBanding = array_keys($sumbuMap);

            $palet = ['#1e3a5f', '#0f766e', '#7c3aed', '#0369a1'];
            foreach ($markets->values() as $idx => $m) {
                $warnaGaris = $palet[$idx % count($palet)];
                $nilaiArr = [];
                $warnaTitik = [];
                $radiusTitik = [];

                foreach ($labelsBanding as $lbl) {
                    $item = $seriPerPasar[$m->id][$lbl] ?? null;
                    $nilaiArr[] = $item ? $item['rata'] : null;
                    $tandaTitik = $item['tanda'] ?? null;
                    $warnaTitik[] = $tandaTitik === 'naik' ? '#dc2626' : ($tandaTitik === 'turun' ? '#ea580c' : $warnaGaris);
                    $radiusTitik[] = $tandaTitik ? 4.5 : 2.5;
                }

                $datasetsBanding[] = [
                    'market_id'   => $m->id,
                    'label'       => $m->nama.' (Rp)',
                    'borderColor' => $warnaGaris,
                    'data'        => $nilaiArr,
                    'pointColors' => $warnaTitik,
                    'pointRadius' => $radiusTitik,
                ];
            }

            // Tabel perbandingan harga antar pasar (2 pasar pertama) + Rata-Rata Kota (#41, tampilan saja)
            $p1 = $markets->values()->get(0);
            $p2 = $markets->values()->get(1);
            $rataKotaArr = [];

            foreach ($labelsBanding as $lbl) {
                $v1 = $p1 ? ($seriPerPasar[$p1->id][$lbl]['rata'] ?? null) : null;
                $v2 = $p2 ? ($seriPerPasar[$p2->id][$lbl]['rata'] ?? null) : null;
                $selisihRp = ($v1 !== null && $v2 !== null) ? ($v1 - $v2) : null;
                $selisihPct = ($selisihRp !== null && $v2 > 0) ? round(($selisihRp / $v2) * 100, 1) : null;

                // Rata-rata kota dihitung hanya untuk tampilan visual, TIDAK dipakai untuk deteksi gejolak
                $nilaiTersedia = [];
                foreach ($markets as $m) {
                    if (isset($seriPerPasar[$m->id][$lbl]['rata'])) {
                        $nilaiTersedia[] = $seriPerPasar[$m->id][$lbl]['rata'];
                    }
                }
                $rataKota = ! empty($nilaiTersedia)
                    ? round(array_sum($nilaiTersedia) / count($nilaiTersedia))
                    : null;
                $rataKotaArr[] = $rataKota;

                $barisBanding[] = [
                    'label'       => $lbl,
                    'harga_1'     => $v1,
                    'harga_2'     => $v2,
                    'selisih_rp'  => $selisihRp,
                    'selisih_pct' => $selisihPct,
                    'rata_kota'   => $rataKota,
                ];
            }

            // Tambahkan garis putus-putus Rata-Rata Kota (tampilan saja) ke grafik perbandingan
            if (count(array_filter($rataKotaArr, fn ($v) => $v !== null)) > 0) {
                $datasetsBanding[] = [
                    'market_id'   => 0,
                    'label'       => 'Rata-Rata Kota (Tampilan Saja)',
                    'borderColor' => '#7c3aed',
                    'dashed'      => true,
                    'data'        => $rataKotaArr,
                    'pointColors' => array_fill(0, count($rataKotaArr), '#7c3aed'),
                    'pointRadius' => array_fill(0, count($rataKotaArr), 0),
                ];
            }
        } elseif ($marketId && $commodityId) {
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

        // Garis bantu acuan +25% Perwali Singkawang 36/2024 khusus mode konsumen (bukan pengganti ambang komoditas)
        $acuanPerwali = (! $bandingPasar && $jenis === 'konsumen' && count($baris) > 0)
            ? round(collect($baris)->avg('rata') * 1.25)
            : null;

        return view('grafik.index', [
            'jenis'           => $jenis,
            'tanpaPasar'      => false,
            'markets'         => $markets,
            'commodities'     => $commodities,
            'marketId'        => $marketId,
            'bandingPasar'    => $bandingPasar,
            'bisaBanding'     => $bisaBanding,
            'datasetsBanding' => $datasetsBanding,
            'barisBanding'    => $barisBanding,
            'commodityId'     => $commodityId,
            'komoditas'       => $komoditas,
            'skala'           => $skala,
            'dari'            => $dari,
            'sampai'          => $sampai,
            'ambang'          => $ambang,
            'jedaMaks'        => $jedaMaks,
            'acuanPerwali'    => $acuanPerwali,
            'baris'           => $baris,
            'labels'          => $bandingPasar ? $labelsBanding : array_column($baris, 'label'),
            'nilai'           => array_column($baris, 'rata'),
            'tanda'           => array_column($baris, 'tanda'),
            'jumlahTanda'     => collect($baris)->whereNotNull('tanda')->count(),
        ]);
    }

    public function bulananBanding(Request $request, PriceSeriesService $series)
    {
        $user = auth()->user();
        $allowedMarketIds = $user->role === 'enumerator' ? $user->allowedMarketIds() : null;
        $tanpaPasar = $user->role === 'enumerator' && empty($allowedMarketIds);

        if ($tanpaPasar) {
            return view('grafik.bulanan-banding', [
                'jenis'         => session('jenis', 'konsumen'),
                'tanpaPasar'    => true,
                'markets'       => collect(),
                'marketId'      => 0,
                'pasar'         => null,
                'daftarBulan'   => [],
                'bulan'         => null,
                'bulanLabel'    => null,
                'bulanLaluLabel'=> null,
                'baris'         => [],
                'jumlahGejolak' => 0,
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
        $pasar = $markets->firstWhere('id', $marketId);

        // Kumpulkan daftar bulan (YYYY-MM) yang memiliki data pada pasar terpilih
        $daftarBulan = [];
        if ($marketId) {
            $tanggalList = Price::where('jenis', $jenis)
                ->where('market_id', $marketId)
                ->orderBy('tanggal', 'desc')
                ->pluck('tanggal');

            foreach ($tanggalList as $t) {
                $ym = $t->format('Y-m');
                if (! isset($daftarBulan[$ym])) {
                    $daftarBulan[$ym] = PriceSeriesService::BULAN[$t->month].' '.$t->year;
                }
            }
        }

        $bulanInput = InputSanitizer::bulan($request->input('bulan'));
        if ($bulanInput !== null && isset($daftarBulan[$bulanInput])) {
            $bulan = $bulanInput;
        } else {
            $bulan = array_key_first($daftarBulan); // default: bulan terakhir yang punya data
        }

        $baris = [];
        $bulanLabel = null;
        $bulanLaluLabel = null;
        $jumlahGejolak = 0;

        if ($marketId && $bulan) {
            $tglKini = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
            // Aturan ketat: bulan sebelumnya WAJIB tepat 1 bulan kalender sebelum bulan terpilih
            $tglLalu = $tglKini->copy()->subMonth();

            $bulanLabel     = PriceSeriesService::BULAN[$tglKini->month].' '.$tglKini->year;
            $bulanLaluLabel = PriceSeriesService::BULAN[$tglLalu->month].' '.$tglLalu->year;

            $dataKini = $this->rataBulananPerKomoditas($jenis, $marketId, $tglKini);
            $dataLalu = $this->rataBulananPerKomoditas($jenis, $marketId, $tglLalu);

            $commodities = Commodity::aktif()->untukJenis($jenis)->orderBy('nama')->get();

            foreach ($commodities as $c) {
                $kini = $dataKini->get($c->id);
                $lalu = $dataLalu->get($c->id);

                // Tampilkan hanya komoditas yang punya data pada bulan terpilih atau bulan sebelumnya
                if (! $kini && ! $lalu) {
                    continue;
                }

                $avgKini  = $kini ? round((float) $kini->rata) : null;
                $hariKini = $kini ? (int) $kini->hari : 0;
                $avgLalu  = $lalu ? round((float) $lalu->rata) : null;
                $hariLalu = $lalu ? (int) $lalu->hari : 0;

                $selisihRp = null;
                $ubah      = null;
                $tanda     = null;

                if ($avgKini !== null && $avgLalu !== null && $avgLalu > 0) {
                    $selisihRp = $avgKini - $avgLalu;
                    $ubah      = round(($selisihRp / $avgLalu) * 100, 1);

                    $ambang = $series->ambangKomoditas($c);
                    if ($ambang !== null && $ambang > 0 && abs($ubah) >= $ambang) {
                        $tanda = $ubah > 0 ? 'naik' : 'turun';
                        $jumlahGejolak++;
                    }
                }

                $baris[] = [
                    'commodity'  => $c,
                    'avg_kini'   => $avgKini,
                    'hari_kini'  => $hariKini,
                    'avg_lalu'   => $avgLalu,
                    'hari_lalu'  => $hariLalu,
                    'selisih_rp' => $selisihRp,
                    'ubah'       => $ubah,
                    'tanda'      => $tanda,
                ];
            }
        }

        return view('grafik.bulanan-banding', [
            'jenis'          => $jenis,
            'tanpaPasar'     => false,
            'markets'        => $markets,
            'marketId'       => $marketId,
            'pasar'          => $pasar,
            'daftarBulan'    => $daftarBulan,
            'bulan'          => $bulan,
            'bulanLabel'     => $bulanLabel,
            'bulanLaluLabel' => $bulanLaluLabel,
            'baris'          => $baris,
            'jumlahGejolak'  => $jumlahGejolak,
        ]);
    }

    public function selisihTelur(Request $request, PriceSeriesService $series)
    {
        $pasarProdusen   = Market::aktif()->where('jenis', 'produsen')->orderBy('nama')->first();
        $marketsKonsumen = Market::aktif()->where('jenis', 'konsumen')->orderBy('nama')->get();

        // Bangun daftar pasangan komoditas Produsen vs Konsumen yang bisa dipilih di dropdown
        $daftarPasangan = [];
        $komoditasGanda = Commodity::aktif()
            ->where('untuk_produsen', true)
            ->where('untuk_konsumen', true)
            ->orderBy('nama')
            ->get();

        foreach ($komoditasGanda as $c) {
            $daftarPasangan["{$c->id}:{$c->id}"] = [
                'prod_id' => $c->id,
                'kons_id' => $c->id,
                'label'   => $c->nama,
            ];
        }

        // Tambahkan pasangan Ayam Hidup (Produsen) vs Daging Ayam Ras (Konsumen) bila keduanya aktif
        $ayamHidup  = Commodity::aktif()->where('nama', 'Ayam Ras Pedaging (Hidup)')->first();
        $dagingAyam = Commodity::aktif()->where('nama', 'Daging Ayam Ras')->first();
        if ($ayamHidup && $dagingAyam) {
            $daftarPasangan["{$ayamHidup->id}:{$dagingAyam->id}"] = [
                'prod_id' => $ayamHidup->id,
                'kons_id' => $dagingAyam->id,
                'label'   => 'Ayam Ras Pedaging (Hidup) vs Daging Ayam Ras',
            ];
        }

        $pasanganKey = (string) $request->input('pasangan');
        if (! isset($daftarPasangan[$pasanganKey])) {
            $pasanganKey = (string) array_key_first($daftarPasangan);
        }
        $pasanganAktif = $daftarPasangan[$pasanganKey] ?? null;

        $marketId = (int) $request->input('market_id');
        if (! $marketsKonsumen->contains('id', $marketId)) {
            $marketId = (int) $marketsKonsumen->first()?->id;
        }
        $pasarKonsumen = $marketsKonsumen->firstWhere('id', $marketId);

        $skala = in_array($request->input('skala'), ['harian', 'mingguan', 'bulanan'], true)
            ? $request->input('skala') : 'harian';

        $dari   = InputSanitizer::tanggal($request->input('dari'));
        $sampai = InputSanitizer::tanggal($request->input('sampai'));

        $baris = [];
        $labels = [];
        $nilaiProdusen = [];
        $nilaiKonsumen = [];

        if ($pasanganAktif && $pasarProdusen && $marketId) {
            $prodId = $pasanganAktif['prod_id'];
            $konsId = $pasanganAktif['kons_id'];

            $baseQuery = Price::where(function ($q) use ($prodId, $konsId, $pasarProdusen, $marketId) {
                $q->where(fn ($sub) => $sub->where('commodity_id', $prodId)->where('jenis', 'produsen')->where('market_id', $pasarProdusen->id))
                    ->orWhere(fn ($sub) => $sub->where('commodity_id', $konsId)->where('jenis', 'konsumen')->where('market_id', $marketId));
            });

            $batas  = (clone $baseQuery)->selectRaw('MIN(tanggal) as awal, MAX(tanggal) as akhir')->first();
            $dari   = $dari ?: ($batas?->awal ? substr((string) $batas->awal, 0, 10) : null);
            $sampai = $sampai ?: ($batas?->akhir ? substr((string) $batas->akhir, 0, 10) : null);

            $dataProd = Price::where('commodity_id', $prodId)
                ->where('jenis', 'produsen')->where('market_id', $pasarProdusen->id)
                ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
                ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
                ->orderBy('tanggal')->get(['tanggal', 'harga']);

            $dataKons = Price::where('commodity_id', $konsId)
                ->where('jenis', 'konsumen')->where('market_id', $marketId)
                ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
                ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
                ->orderBy('tanggal')->get(['tanggal', 'harga']);

            $agrProd = collect($series->agregasi($dataProd, $skala, null))->keyBy('label');
            $agrKons = collect($series->agregasi($dataKons, $skala, null))->keyBy('label');

            $sumbuMap = [];
            foreach ($agrProd as $lbl => $b) {
                $sumbuMap[$lbl] = $b['tanggal'];
            }
            foreach ($agrKons as $lbl => $b) {
                if (! isset($sumbuMap[$lbl])) {
                    $sumbuMap[$lbl] = $b['tanggal'];
                }
            }
            asort($sumbuMap);
            $labels = array_keys($sumbuMap);

            foreach ($labels as $lbl) {
                $hp = $agrProd->get($lbl)['rata'] ?? null;
                $hk = $agrKons->get($lbl)['rata'] ?? null;
                $selisih = ($hp !== null && $hk !== null) ? ($hk - $hp) : null;
                $marginPct = ($selisih !== null && $hp > 0) ? round(($selisih / $hp) * 100, 1) : null;

                $nilaiProdusen[] = $hp;
                $nilaiKonsumen[] = $hk;

                $baris[] = [
                    'label'          => $lbl,
                    'harga_produsen' => $hp,
                    'harga_konsumen' => $hk,
                    'selisih_rp'     => $selisih,
                    'margin_pct'     => $marginPct,
                ];
            }
        }

        return view('grafik.selisih-telur', [
            'daftarPasangan'  => $daftarPasangan,
            'pasanganKey'     => $pasanganKey,
            'pasanganAktif'   => $pasanganAktif,
            'marketsKonsumen' => $marketsKonsumen,
            'marketId'        => $marketId,
            'pasarProdusen'   => $pasarProdusen,
            'pasarKonsumen'   => $pasarKonsumen,
            'skala'           => $skala,
            'dari'            => $dari,
            'sampai'          => $sampai,
            'baris'           => $baris,
            'labels'          => $labels,
            'nilaiProdusen'   => $nilaiProdusen,
            'nilaiKonsumen'   => $nilaiKonsumen,
        ]);
    }

    private function rataBulananPerKomoditas(string $jenis, int $marketId, Carbon $awalBulan)
    {
        $awal  = $awalBulan->copy()->startOfMonth()->format('Y-m-d');
        $akhir = $awalBulan->copy()->endOfMonth()->format('Y-m-d');

        // Pada MySQL gunakan Stored Procedure sp_rekap_bulanan_pasar; fallback Eloquent untuk SQLite
        if (DB::getDriverName() === 'mysql') {
            return collect(DB::select('CALL sp_rekap_bulanan_pasar(?, ?, ?, ?)', [$jenis, $marketId, $awal, $akhir]))
                ->keyBy('commodity_id');
        }

        return Price::where('jenis', $jenis)
            ->where('market_id', $marketId)
            ->whereDate('tanggal', '>=', $awal)
            ->whereDate('tanggal', '<=', $akhir)
            ->groupBy('commodity_id')
            ->selectRaw('commodity_id, AVG(harga) as rata, COUNT(DISTINCT tanggal) as hari')
            ->get()
            ->keyBy('commodity_id');
    }
}
