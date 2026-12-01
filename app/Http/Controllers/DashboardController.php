<?php

namespace App\Http\Controllers;

use App\Models\Import;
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
        $tanpaPasar = $user->role === 'enumerator' && ! $user->market_id;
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
                'cuaca'           => $cuaca,
            ]);
        }

        // Enumerator dibatasi pada pasar & jenis pasarnya sendiri
        $marketFilterId = $user->role === 'enumerator' ? $user->market_id : null;
        $jenis = ($user->role === 'enumerator' && $user->market)
            ? $user->market->jenis
            : session('jenis', 'konsumen');

        // Pada MySQL gunakan Stored Procedure sp_ringkasan_dashboard; fallback Eloquent untuk SQLite (PHPUnit)
        if (DB::getDriverName() === 'mysql') {
            $ringkas         = DB::selectOne('CALL sp_ringkasan_dashboard(?, ?)', [$jenis, $marketFilterId ?? 0]);
            $jumlahHarga     = (int) ($ringkas->jumlah_harga ?? 0);
            $jumlahKomoditas = (int) ($ringkas->jumlah_komoditas ?? 0);
            $jumlahImpor     = (int) ($ringkas->jumlah_impor ?? 0);
            $batas           = $ringkas;
        } else {
            $priceBase = Price::where('jenis', $jenis)
                ->when($marketFilterId, fn ($q) => $q->where('market_id', $marketFilterId));

            $jumlahHarga     = (clone $priceBase)->count();
            $jumlahKomoditas = (clone $priceBase)->distinct('commodity_id')->count('commodity_id');
            $batas           = (clone $priceBase)->selectRaw('MIN(tanggal) as awal, MAX(tanggal) as akhir')->first();

            $jumlahImpor = Import::where('jenis', $jenis)
                ->where('status', 'selesai')
                ->when($marketFilterId, fn ($q) => $q->where('market_id', $marketFilterId))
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
            ->when($marketFilterId, fn ($q) => $q->where('market_id', $marketFilterId))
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

        return view('dashboard', [
            'tanpaPasar'      => false,
            'jenis'           => $jenis,
            'jumlahHarga'     => $jumlahHarga,
            'rentangTanggal'  => $rentangTanggal,
            'jumlahKomoditas' => $jumlahKomoditas,
            'jumlahImpor'     => $jumlahImpor,
            'gejolakTerbaru'  => $gejolakTerbaru,
            'cuaca'           => $cuaca,
        ]);
    }

    private function formatTanggalId(string $ymd): string
    {
        $t = Carbon::parse($ymd);

        return $t->format('d').' '.PriceSeriesService::BULAN[$t->month].' '.$t->format('Y');
    }
}
