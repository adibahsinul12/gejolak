<?php

namespace App\Http\Controllers;

use App\Models\Import;
use App\Models\Price;
use App\Services\PriceSeriesService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(PriceSeriesService $series)
    {
        $user = auth()->user();
        $tanpaPasar = $user->role === 'enumerator' && ! $user->market_id;

        if ($tanpaPasar) {
            return view('dashboard', [
                'tanpaPasar'       => true,
                'jenis'            => session('jenis', 'konsumen'),
                'jumlahHarga'      => 0,
                'rentangTanggal'   => 'Belum ada data',
                'jumlahKomoditas'  => 0,
                'jumlahImpor'      => 0,
                'gejolakTerbaru'   => [],
            ]);
        }

        // Enumerator dibatasi pada pasar & jenis pasarnya sendiri
        $marketFilterId = $user->role === 'enumerator' ? $user->market_id : null;
        $jenis = ($user->role === 'enumerator' && $user->market)
            ? $user->market->jenis
            : session('jenis', 'konsumen');

        $priceBase = Price::where('jenis', $jenis)
            ->when($marketFilterId, fn ($q) => $q->where('market_id', $marketFilterId));

        $jumlahHarga     = (clone $priceBase)->count();
        $jumlahKomoditas = (clone $priceBase)->distinct('commodity_id')->count('commodity_id');
        $batas           = (clone $priceBase)->selectRaw('MIN(tanggal) as awal, MAX(tanggal) as akhir')->first();

        $rentangTanggal = 'Belum ada data';
        if ($batas && $batas->awal && $batas->akhir) {
            $awal  = $this->formatTanggalId(substr((string) $batas->awal, 0, 10));
            $akhir = $this->formatTanggalId(substr((string) $batas->akhir, 0, 10));
            $rentangTanggal = $awal === $akhir ? $awal : "{$awal} s.d. {$akhir}";
        }

        $jumlahImpor = Import::where('jenis', $jenis)
            ->where('status', 'selesai')
            ->when($marketFilterId, fn ($q) => $q->where('market_id', $marketFilterId))
            ->count();

        // Hitung 10 gejolak harian terbaru dari komoditas yang dipantau (jeda maks 3 hari)
        $gejolakTerbaru = $this->hitungGejolakTerbaru($jenis, $marketFilterId, $series);

        return view('dashboard', [
            'tanpaPasar'      => false,
            'jenis'           => $jenis,
            'jumlahHarga'     => $jumlahHarga,
            'rentangTanggal'  => $rentangTanggal,
            'jumlahKomoditas' => $jumlahKomoditas,
            'jumlahImpor'     => $jumlahImpor,
            'gejolakTerbaru'  => $gejolakTerbaru,
        ]);
    }

    private function hitungGejolakTerbaru(string $jenis, ?int $marketFilterId, PriceSeriesService $series): array
    {
        $jedaMaks = (int) config('harpa.jeda_maks_hari', 3);

        $prices = Price::with(['commodity', 'market'])
            ->where('jenis', $jenis)
            ->when($marketFilterId, fn ($q) => $q->where('market_id', $marketFilterId))
            ->whereHas('commodity', fn ($q) => $q->where('aktif', true)->where('dipantau', true))
            ->orderBy('tanggal')
            ->get();

        $kejadian = [];

        foreach ($prices->groupBy(fn ($p) => $p->market_id.'|'.$p->commodity_id) as $items) {
            $contoh = $items->first();
            $ambang = $series->ambangKomoditas($contoh->commodity);
            if ($ambang === null || $ambang <= 0) {
                continue;
            }

            $baris = $series->agregasi($items, 'harian', $ambang, $jedaMaks);

            foreach ($baris as $b) {
                if ($b['tanda'] === null) {
                    continue;
                }

                $tgl = Carbon::parse($b['tanggal']);
                $kejadian[] = [
                    'tanggal'        => $b['tanggal'],
                    'tanggal_label'  => $this->formatTanggalId($b['tanggal']),
                    'commodity_id'   => $contoh->commodity_id,
                    'commodity_nama' => $contoh->commodity->nama,
                    'market_id'      => $contoh->market_id,
                    'market_nama'    => $contoh->market->nama,
                    'harga'          => $b['rata'],
                    'ubah'           => $b['ubah'],
                    'tanda'          => $b['tanda'],
                    'dari'           => $tgl->copy()->subDays(7)->format('Y-m-d'),
                    'sampai'         => $tgl->copy()->addDays(7)->format('Y-m-d'),
                ];
            }
        }

        // Urutkan terbaru terlebih dahulu dan ambil maksimal 10 kejadian
        usort($kejadian, fn ($a, $b) => strcmp($b['tanggal'], $a['tanggal']));

        return array_slice($kejadian, 0, 10);
    }

    private function formatTanggalId(string $ymd): string
    {
        $t = Carbon::parse($ymd);

        return $t->format('d').' '.PriceSeriesService::BULAN[$t->month].' '.$t->format('Y');
    }
}
