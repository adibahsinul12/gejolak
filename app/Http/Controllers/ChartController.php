<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Services\PriceSeriesService;
use Carbon\Carbon;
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

        // Garis bantu acuan +25% Perwali Singkawang 36/2024 khusus mode konsumen (bukan pengganti ambang komoditas)
        $acuanPerwali = ($jenis === 'konsumen' && count($baris) > 0)
            ? round(collect($baris)->avg('rata') * 1.25)
            : null;

        return view('grafik.index', [
            'jenis'        => $jenis,
            'tanpaPasar'   => false,
            'markets'      => $markets,
            'commodities'  => $commodities,
            'marketId'     => $marketId,
            'commodityId'  => $commodityId,
            'komoditas'    => $komoditas,
            'skala'        => $skala,
            'dari'         => $dari,
            'sampai'       => $sampai,
            'ambang'       => $ambang,
            'jedaMaks'     => $jedaMaks,
            'acuanPerwali' => $acuanPerwali,
            'baris'        => $baris,
            'labels'       => array_column($baris, 'label'),
            'nilai'        => array_column($baris, 'rata'),
            'tanda'        => array_column($baris, 'tanda'),
            'jumlahTanda'  => collect($baris)->whereNotNull('tanda')->count(),
        ]);
    }

    public function bulananBanding(Request $request, PriceSeriesService $series)
    {
        $user = auth()->user();
        $tanpaPasar = $user->role === 'enumerator' && ! $user->market_id;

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

        $bulanInput = (string) $request->input('bulan');
        if (preg_match('/^\d{4}-\d{2}$/', $bulanInput) && isset($daftarBulan[$bulanInput])) {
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

    private function rataBulananPerKomoditas(string $jenis, int $marketId, Carbon $awalBulan)
    {
        $awal  = $awalBulan->copy()->startOfMonth()->format('Y-m-d');
        $akhir = $awalBulan->copy()->endOfMonth()->format('Y-m-d');

        // Aman untuk MySQL ONLY_FULL_GROUP_BY dan SQLite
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
