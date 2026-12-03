<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Services\PriceSeriesService;
use App\Support\InputSanitizer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $tampilan = $request->input('tampilan') === 'bulanan' ? 'bulanan' : 'harian';
        $ctx = $this->siapkanFilter($request);

        if ($ctx['tanpaPasar']) {
            return view('arsip.index', $ctx + [
                'tampilan'      => $tampilan,
                'prices'        => null,
                'rekapBulanan'  => collect(),
                'totalBarisRaw' => 0,
            ]);
        }

        $totalBarisRaw = (clone $ctx['query'])->count();

        if ($tampilan === 'bulanan') {
            $semua = (clone $ctx['query'])
                ->orderBy('tanggal', 'desc')
                ->get();

            $rekapBulanan = $semua
                ->groupBy(fn (Price $p) => $p->tanggal->format('Y-m').'|'.$p->market_id.'|'.$p->commodity_id)
                ->map(function ($items) {
                    /** @var Price $first */
                    $first = $items->first();
                    $ym = $first->tanggal->format('Y-m');
                    $dt = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
                    $hargaList = $items->pluck('harga')->map(fn ($v) => (float) $v);
                    $hariUnik = $items->map(fn (Price $p) => $p->tanggal->format('Y-m-d'))->unique()->count();

                    return [
                        'ym'             => $ym,
                        'bulan_label'    => PriceSeriesService::BULAN[$dt->month].' '.$dt->year,
                        'awal'           => $dt->copy()->startOfMonth()->format('Y-m-d'),
                        'akhir'          => $dt->copy()->endOfMonth()->format('Y-m-d'),
                        'market_id'      => $first->market_id,
                        'market_nama'    => $first->market?->nama ?? '-',
                        'commodity_id'   => $first->commodity_id,
                        'commodity_nama' => $first->commodity?->nama ?? '-',
                        'hari'           => $hariUnik,
                        'hari_kalender'  => $dt->daysInMonth,
                        'rata'           => round($hargaList->avg(), 0),
                        'min'            => $hargaList->min(),
                        'maks'           => $hargaList->max(),
                    ];
                })
                ->sortByDesc(fn ($r) => $r['ym'].'|'.$r['market_nama'].'|'.$r['commodity_nama'])
                ->values();

            unset($ctx['query']);

            return view('arsip.index', $ctx + [
                'tampilan'      => 'bulanan',
                'prices'        => null,
                'rekapBulanan'  => $rekapBulanan,
                'totalBarisRaw' => $totalBarisRaw,
            ]);
        }

        $prices = $ctx['query']
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        unset($ctx['query']);

        return view('arsip.index', $ctx + [
            'tampilan'      => 'harian',
            'prices'        => $prices,
            'rekapBulanan'  => collect(),
            'totalBarisRaw' => $totalBarisRaw,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $ctx = $this->siapkanFilter($request);

        if ($ctx['tanpaPasar']) {
            return redirect()->route('arsip.index')
                ->withErrors(['arsip' => 'Akun belum memiliki pasar.']);
        }

        $rows = $ctx['query']
            ->orderBy('tanggal', 'asc')
            ->orderBy('market_id', 'asc')
            ->orderBy('commodity_id', 'asc')
            ->get();

        if ($rows->isEmpty()) {
            return redirect()->route('arsip.index', $request->query())
                ->withErrors(['arsip' => 'Tidak ada data arsip untuk diekspor sesuai filter saat ini.']);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Arsip Data Harga');

        $pasarLabel = $ctx['marketId']
            ? ($ctx['markets']->firstWhere('id', $ctx['marketId'])?->nama ?? '-')
            : 'Semua Pasar';
        $rentangLabel = ($ctx['dari'] || $ctx['sampai'])
            ? (($ctx['dari'] ?: 'Awal').' s.d. '.($ctx['sampai'] ?: 'Terbaru'))
            : 'Semua Tanggal';

        $sheet->fromArray([
            ['ARSIP DATA MENTAH HARGA PANGAN (HARPA) — KOTA SINGKAWANG'],
            [InputSanitizer::selExcel('Mode: '.ucfirst($ctx['jenis']).' | Pasar: '.$pasarLabel.' | Rentang: '.$rentangLabel.' | Total: '.$rows->count().' baris')],
            [],
            ['No', 'Tanggal', 'Komoditas', 'Satuan', 'Pasar', 'Jenis', 'Harga (Rp)', 'Sumber'],
        ], null, 'A1');

        $rowNum = 5;
        $no = 1;
        foreach ($rows as $p) {
            $sheet->fromArray([
                [
                    $no++,
                    $p->tanggal->format('Y-m-d'),
                    $this->amankanSelExcel($p->commodity?->nama ?? '-'),
                    $this->amankanSelExcel($p->commodity?->satuan ?? '-'),
                    $this->amankanSelExcel($p->market?->nama ?? '-'),
                    ucfirst($p->jenis),
                    (float) $p->harga,
                    ucfirst($p->sumber),
                ],
            ], null, "A{$rowNum}");
            $rowNum++;
        }

        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $namaFile = 'arsip_harga_harpa_'.$ctx['jenis'].'_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function siapkanFilter(Request $request): array
    {
        $user = auth()->user();
        $tanpaPasar = $user->role === 'enumerator' && ! $user->market_id;

        if ($tanpaPasar) {
            return [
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
            ];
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

        $dari   = InputSanitizer::tanggal($request->input('dari'));
        $sampai = InputSanitizer::tanggal($request->input('sampai'));
        $cari   = mb_substr(trim((string) $request->input('cari', '')), 0, 100);
        $cariLike = $cari !== '' ? InputSanitizer::escapeLike($cari) : '';

        /** @var Builder $query */
        $query = Price::with(['commodity', 'market'])
            ->where('jenis', $jenis)
            ->when($marketId, fn ($q) => $q->where('market_id', $marketId))
            ->when($commodityId, fn ($q) => $q->where('commodity_id', $commodityId))
            ->when($sumber !== 'semua', fn ($q) => $q->where('sumber', $sumber))
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->when($cariLike !== '', function ($q) use ($cariLike) {
                $q->where(function ($sub) use ($cariLike) {
                    $sub->whereHas('commodity', fn ($c) => $c->where('nama', 'like', "%{$cariLike}%"))
                        ->orWhereHas('market', fn ($m) => $m->where('nama', 'like', "%{$cariLike}%"));
                });
            });

        return [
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
            'query'       => $query,
        ];
    }

    private function amankanSelExcel(string $teks): string
    {
        return InputSanitizer::selExcel($teks);
    }
}
