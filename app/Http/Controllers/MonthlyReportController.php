<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\PriceAlert;
use App\Services\PriceSeriesService;
use App\Support\InputSanitizer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MonthlyReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->siapkanData($request);

        return view('laporan.bulanan', $data);
    }

    public function exportExcel(Request $request)
    {
        $data = $this->siapkanData($request);

        if (! empty($data['tanpaPasar']) || empty($data['baris'])) {
            return redirect()->route('laporan.bulanan')
                ->withErrors(['laporan' => 'Tidak ada data laporan untuk diekspor.']);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Bulanan');

        $sheet->fromArray([
            ['LAPORAN BULANAN HARGA PANGAN & GEJOLAK (HARPA)'],
            [$this->amankanSelExcel('Pasar: '.($data['pasar']?->nama ?? '-').' | Mode: '.ucfirst($data['jenis']).' | Bulan: '.$data['bulanLabel'])],
            [],
            ['Komoditas', 'Satuan', 'Hari Terisi', 'Rata-Rata (Rp)', 'Minimum (Rp)', 'Maksimum (Rp)', 'Jumlah Peringatan', 'Daftar Alasan'],
        ], null, 'A1');

        $rowNum = 5;
        foreach ($data['baris'] as $b) {
            $alasanTeks = empty($b['alasan']) ? '-' : $this->amankanSelExcel(implode('; ', $b['alasan']));
            $sheet->fromArray([
                [
                    $this->amankanSelExcel($b['commodity']->nama),
                    $this->amankanSelExcel($b['commodity']->satuan),
                    $b['hari'],
                    $b['rata'],
                    $b['min'],
                    $b['maks'],
                    $b['jumlah_peringatan'],
                    $alasanTeks,
                ],
            ], null, "A{$rowNum}");
            $rowNum++;
        }

        // Gabungkan judul & subjudul agar tidak melebarkan kolom A secara berlebihan saat auto-size
        $sheet->mergeCells('A1:H1');
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A4:H4')->getFont()->setBold(true);

        if ($rowNum > 5) {
            $lastRow = $rowNum - 1;
            $sheet->getStyle("D5:F{$lastRow}")->getNumberFormat()->setFormatCode('#,##0');
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $namaFile = 'laporan_harpa_'.$data['jenis'].'_'.$data['bulan'].'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Cegah Formula Injection pada Excel jika teks pengguna diawali =, +, -, atau @.
     */
    private function amankanSelExcel(string $teks): string
    {
        return InputSanitizer::selExcel($teks);
    }

    private function siapkanData(Request $request): array
    {
        $user = auth()->user();
        $allowedMarketIds = $user->role === 'enumerator' ? $user->allowedMarketIds() : null;
        $tanpaPasar = $user->role === 'enumerator' && empty($allowedMarketIds);

        if ($tanpaPasar) {
            return [
                'jenis'       => session('jenis', 'konsumen'),
                'tanpaPasar'  => true,
                'markets'     => collect(),
                'marketId'    => 0,
                'pasar'       => null,
                'daftarBulan' => [],
                'bulan'       => null,
                'bulanLabel'  => null,
                'baris'       => [],
            ];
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
        $bulan = ($bulanInput !== null && isset($daftarBulan[$bulanInput]))
            ? $bulanInput
            : array_key_first($daftarBulan);

        $baris = [];
        $bulanLabel = null;

        if ($marketId && $bulan) {
            $tgl = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
            $awal = $tgl->copy()->startOfMonth()->format('Y-m-d');
            $akhir = $tgl->copy()->endOfMonth()->format('Y-m-d');
            $bulanLabel = PriceSeriesService::BULAN[$tgl->month].' '.$tgl->year;

            // Agregasi harga per komoditas: Stored Procedure di MySQL, fallback Eloquent di SQLite
            if (DB::getDriverName() === 'mysql') {
                $rekapHarga = collect(DB::select('CALL sp_rekap_bulanan_pasar(?, ?, ?, ?)', [$jenis, $marketId, $awal, $akhir]))
                    ->keyBy('commodity_id');
            } else {
                $rekapHarga = Price::where('jenis', $jenis)
                    ->where('market_id', $marketId)
                    ->whereDate('tanggal', '>=', $awal)
                    ->whereDate('tanggal', '<=', $akhir)
                    ->groupBy('commodity_id')
                    ->selectRaw('commodity_id, AVG(harga) as rata, MAX(harga) as maks, MIN(harga) as min, COUNT(DISTINCT tanggal) as hari')
                    ->get()
                    ->keyBy('commodity_id');
            }

            // Ambil peringatan & alasan pada bulan dan pasar yang sama
            $alerts = PriceAlert::with(['reasons.reasonTemplate'])
                ->where('jenis', $jenis)
                ->where('market_id', $marketId)
                ->whereDate('tanggal', '>=', $awal)
                ->whereDate('tanggal', '<=', $akhir)
                ->get()
                ->groupBy('commodity_id');

            $commodities = Commodity::aktif()->untukJenis($jenis)->orderBy('nama')->get();

            foreach ($commodities as $c) {
                $h = $rekapHarga->get($c->id);
                if (! $h) {
                    continue;
                }

                $alertKom = $alerts->get($c->id, collect());
                $daftarAlasan = [];
                foreach ($alertKom as $a) {
                    foreach ($a->reasons as $r) {
                        $bagian = array_filter([
                            $r->reasonTemplate?->teks,
                            $r->catatan,
                        ]);
                        if (! empty($bagian)) {
                            $daftarAlasan[] = $a->tanggal->format('d/m').': '.implode(' — ', $bagian);
                        }
                    }
                }

                $baris[] = [
                    'commodity'         => $c,
                    'hari'              => (int) $h->hari,
                    'rata'              => round((float) $h->rata),
                    'min'               => round((float) $h->min),
                    'maks'              => round((float) $h->maks),
                    'jumlah_peringatan' => $alertKom->count(),
                    'alasan'            => array_values(array_unique($daftarAlasan)),
                ];
            }
        }

        return [
            'jenis'       => $jenis,
            'tanpaPasar'  => false,
            'markets'     => $markets,
            'marketId'    => $marketId,
            'pasar'       => $pasar,
            'daftarBulan' => $daftarBulan,
            'bulan'       => $bulan,
            'bulanLabel'  => $bulanLabel,
            'baris'       => $baris,
        ];
    }
}
