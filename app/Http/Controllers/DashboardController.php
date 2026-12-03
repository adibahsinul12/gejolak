<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Import;
use App\Models\Market;
use App\Models\Price;
use App\Models\PriceAlert;
use App\Services\BmkgWeatherService;
use App\Services\PriceSeriesService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(BmkgWeatherService $bmkg)
    {
        $user = auth()->user();
        $allowedMarketIds = $user->role === 'enumerator' ? $user->allowedMarketIds() : null;
        $tanpaPasar = $user->role === 'enumerator' && empty($allowedMarketIds);
        $cuaca = $bmkg->ambilPrakiraan();

        if ($tanpaPasar) {
            return view('dashboard', [
                'tanpaPasar'      => true,
                'jenis'           => session('jenis', 'konsumen'),
                'jumlahHarga'     => 0,
                'rentangTanggal'  => 'Belum ada data',
                'jumlahKomoditas' => 0,
                'jumlahImpor'     => 0,
                'gejolakTerbaru'  => [],
                'statusPasar'     => [],
                'cuaca'           => $cuaca,
            ]);
        }

        // Enumerator dibatasi pada pasar & jenis pasar yang ditugaskan kepadanya
        $allowedJenis = $user->role === 'enumerator' ? $user->allowedJenis() : [];
        $jenis = ($user->role === 'enumerator' && count($allowedJenis) === 1)
            ? $allowedJenis[0]
            : session('jenis', $allowedJenis[0] ?? 'konsumen');

        // Pada MySQL gunakan Stored Procedure sp_ringkasan_dashboard bila 0 atau 1 pasar; Eloquent bila multi-pasar/SQLite
        if (DB::getDriverName() === 'mysql' && ($allowedMarketIds === null || count($allowedMarketIds) === 1)) {
            $singleMarketId  = $allowedMarketIds ? $allowedMarketIds[0] : 0;
            $ringkas         = DB::selectOne('CALL sp_ringkasan_dashboard(?, ?)', [$jenis, $singleMarketId]);
            $jumlahHarga     = (int) ($ringkas->jumlah_harga ?? 0);
            $jumlahKomoditas = (int) ($ringkas->jumlah_komoditas ?? 0);
            $jumlahImpor     = (int) ($ringkas->jumlah_impor ?? 0);
            $batas           = $ringkas;
        } else {
            $priceBase = Price::where('jenis', $jenis)
                ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('market_id', $allowedMarketIds));

            $jumlahHarga     = (clone $priceBase)->count();
            $jumlahKomoditas = (clone $priceBase)->distinct('commodity_id')->count('commodity_id');
            $batas           = (clone $priceBase)->selectRaw('MIN(tanggal) as awal, MAX(tanggal) as akhir')->first();

            $jumlahImpor = Import::where('jenis', $jenis)
                ->where('status', 'selesai')
                ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('market_id', $allowedMarketIds))
                ->count();
        }

        $rentangTanggal = 'Belum ada data';
        if ($batas && $batas->awal && $batas->akhir) {
            $awal  = $this->formatTanggalId(substr((string) $batas->awal, 0, 10));
            $akhir = $this->formatTanggalId(substr((string) $batas->akhir, 0, 10));
            $rentangTanggal = $awal === $akhir ? $awal : "{$awal} s.d. {$akhir}";
        }

        // Baca 10 peringatan terbaru dari tabel price_alerts (Task 6)
        $alerts = PriceAlert::with(['commodity', 'market'])
            ->where('jenis', $jenis)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('market_id', $allowedMarketIds))
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        $gejolakTerbaru = $alerts->map(function (PriceAlert $a) {
            $tgl = $a->tanggal;

            return [
                'tanggal_label'  => $this->formatTanggalId($tgl->format('Y-m-d')),
                'commodity_id'   => $a->commodity_id,
                'commodity_nama' => $a->commodity?->nama ?? '-',
                'market_id'      => $a->market_id,
                'market_nama'    => $a->market?->nama ?? '-',
                'metode'         => $a->metode,
                'nilai'          => $a->nilai,
                'tingkat'        => $a->tingkat,
                'dari'           => $tgl->copy()->subDays(7)->format('Y-m-d'),
                'sampai'         => $tgl->copy()->addDays(7)->format('Y-m-d'),
            ];
        })->all();

        $statusPasar = $this->bangunStatusPasar($jenis, $allowedMarketIds);

        return view('dashboard', [
            'tanpaPasar'      => false,
            'jenis'           => $jenis,
            'jumlahHarga'     => $jumlahHarga,
            'rentangTanggal'  => $rentangTanggal,
            'jumlahKomoditas' => $jumlahKomoditas,
            'jumlahImpor'     => $jumlahImpor,
            'gejolakTerbaru'  => $gejolakTerbaru,
            'statusPasar'     => $statusPasar,
            'cuaca'           => $cuaca,
        ]);
    }

    /**
     * Tracking status kelengkapan setoran data per pasar untuk mode aktif.
     */
    private function bangunStatusPasar(string $jenis, ?array $allowedMarketIds): array
    {
        $markets = Market::aktif()
            ->where('jenis', $jenis)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('id', $allowedMarketIds))
            ->orderBy('nama')
            ->get();

        if ($markets->isEmpty()) {
            return [];
        }

        $totalKomoditasAktif = Commodity::aktif()->untukJenis($jenis)->count();
        $hariIni = now()->format('Y-m-d');

        $ringkasPasar = Price::where('jenis', $jenis)
            ->whereIn('market_id', $markets->pluck('id'))
            ->groupBy('market_id')
            ->selectRaw('market_id, MAX(tanggal) as terakhir, COUNT(*) as total_baris')
            ->get()
            ->keyBy('market_id');

        $hasil = [];
        foreach ($markets as $m) {
            $info = $ringkasPasar->get($m->id);
            $tglTerakhir = $info && $info->terakhir ? substr((string) $info->terakhir, 0, 10) : null;

            $komoditasTerakhir = 0;
            $sudahHariIni = false;
            if ($tglTerakhir) {
                $komoditasTerakhir = Price::where('jenis', $jenis)
                    ->where('market_id', $m->id)
                    ->whereDate('tanggal', $tglTerakhir)
                    ->distinct('commodity_id')
                    ->count('commodity_id');
                $sudahHariIni = $tglTerakhir === $hariIni;
            }

            $hasil[] = [
                'id'                 => $m->id,
                'nama'               => $m->nama,
                'total_baris'        => (int) ($info->total_baris ?? 0),
                'tanggal_terakhir'   => $tglTerakhir ? $this->formatTanggalId($tglTerakhir) : null,
                'sudah_hari_ini'     => $sudahHariIni,
                'komoditas_terakhir' => $komoditasTerakhir,
                'total_komoditas'    => $totalKomoditasAktif,
            ];
        }

        return $hasil;
    }

    private function formatTanggalId(string $ymd): string
    {
        $t = Carbon::parse($ymd);

        return $t->format('d').' '.PriceSeriesService::BULAN[$t->month].' '.$t->format('Y');
    }
}
