<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\PriceSeriesService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $tampilan = $request->input('tampilan') === 'bulanan' ? 'bulanan' : 'harian';
        $aksi = trim((string) $request->input('aksi', ''));
        $bulan = trim((string) $request->input('bulan', ''));
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = '';
        }

        $baseQuery = ActivityLog::with('user')
            ->when($aksi !== '', fn ($q) => $q->where('aksi', $aksi))
            ->when($bulan !== '', function ($q) use ($bulan) {
                $dt = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
                $q->whereBetween('created_at', [$dt->copy()->startOfMonth(), $dt->copy()->endOfMonth()]);
            });

        $daftarAksi = ActivityLog::select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');

        if ($tampilan === 'bulanan') {
            $semua = (clone $baseQuery)->latest()->get();
            $rekapBulanan = $semua
                ->groupBy(fn (ActivityLog $l) => $l->created_at->timezone('Asia/Pontianak')->format('Y-m').'|'.$l->aksi)
                ->map(function ($items) {
                    /** @var ActivityLog $first */
                    $first = $items->first();
                    $dtWib = $first->created_at->timezone('Asia/Pontianak');
                    $ym = $dtWib->format('Y-m');

                    return [
                        'ym'          => $ym,
                        'bulan_label' => PriceSeriesService::BULAN[$dtWib->month].' '.$dtWib->year,
                        'aksi'        => $first->aksi,
                        'jumlah'      => $items->count(),
                        'terakhir'    => $dtWib->format('d-m-Y H:i'),
                    ];
                })
                ->sortByDesc(fn ($r) => $r['ym'].'|'.str_pad((string) $r['jumlah'], 6, '0', STR_PAD_LEFT))
                ->values();

            return view('admin.activity-logs.index', [
                'tampilan'     => 'bulanan',
                'logs'         => null,
                'rekapBulanan' => $rekapBulanan,
                'daftarAksi'   => $daftarAksi,
                'aksi'         => $aksi,
                'bulan'        => $bulan,
            ]);
        }

        $logs = $baseQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.activity-logs.index', [
            'tampilan'     => 'harian',
            'logs'         => $logs,
            'rekapBulanan' => collect(),
            'daftarAksi'   => $daftarAksi,
            'aksi'         => $aksi,
            'bulan'        => $bulan,
        ]);
    }
}
