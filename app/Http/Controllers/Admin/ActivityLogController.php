<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ActivityLogArchive;
use App\Services\ActivityLogRetentionService;
use App\Services\PriceSeriesService;
use App\Support\InputSanitizer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ActivityLogController extends Controller
{
    public function index(Request $request, ActivityLogRetentionService $retention)
    {
        // Jalankan retensi otomatis secara berkala (maksimal 1x per 6 jam) agar tetap jalan di localhost/XAMPP
        $retention->maintain(false);

        $tampilanInput = (string) $request->input('tampilan', 'harian');
        $tampilan = in_array($tampilanInput, ['bulanan', 'harian', 'arsip'], true) ? $tampilanInput : 'harian';
        $aksi = mb_substr(trim((string) $request->input('aksi', '')), 0, 60);
        $bulan = InputSanitizer::bulan($request->input('bulan')) ?? '';

        $hasArchiveTable = Schema::hasTable('activity_log_archives');
        $jumlahArsip = $hasArchiveTable ? ActivityLogArchive::count() : 0;

        if ($tampilan === 'arsip') {
            $daftarAksi = $hasArchiveTable
                ? ActivityLogArchive::select('aksi')->distinct()->orderBy('aksi')->pluck('aksi')
                : collect();

            $arsipLogs = $hasArchiveTable
                ? ActivityLogArchive::with('user')
                    ->when($aksi !== '', fn ($q) => $q->where('aksi', $aksi))
                    ->when($bulan !== '', function ($q) use ($bulan) {
                        $dt = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
                        $q->whereBetween('logged_at', [$dt->copy()->startOfMonth(), $dt->copy()->endOfMonth()]);
                    })
                    ->orderByDesc('logged_at')
                    ->paginate(10)
                    ->withQueryString()
                : null;

            return view('admin.activity-logs.index', [
                'tampilan'     => 'arsip',
                'logs'         => null,
                'arsipLogs'    => $arsipLogs,
                'rekapBulanan' => collect(),
                'daftarAksi'   => $daftarAksi,
                'aksi'         => $aksi,
                'bulan'        => $bulan,
                'jumlahArsip'  => $jumlahArsip,
            ]);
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
                'arsipLogs'    => null,
                'rekapBulanan' => $rekapBulanan,
                'daftarAksi'   => $daftarAksi,
                'aksi'         => $aksi,
                'bulan'        => $bulan,
                'jumlahArsip'  => $jumlahArsip,
            ]);
        }

        $logs = $baseQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.activity-logs.index', [
            'tampilan'     => 'harian',
            'logs'         => $logs,
            'arsipLogs'    => null,
            'rekapBulanan' => collect(),
            'daftarAksi'   => $daftarAksi,
            'aksi'         => $aksi,
            'bulan'        => $bulan,
            'jumlahArsip'  => $jumlahArsip,
        ]);
    }

    public function rapikan(ActivityLogRetentionService $retention)
    {
        $hasil = $retention->maintain(true);

        if ($hasil['archived'] === 0 && $hasil['deleted'] === 0) {
            return redirect()->route('admin.log.index', ['tampilan' => 'arsip'])
                ->with('ok', 'Semua log sudah rapi. Belum ada log aktif di atas 30 hari atau arsip kedaluwarsa.');
        }

        return redirect()->route('admin.log.index', ['tampilan' => 'arsip'])
            ->with('ok', "Berhasil merapikan log: {$hasil['archived']} log (>30 hari) dipindahkan ke arsip, dan {$hasil['deleted']} arsip kedaluwarsa dihapus permanen.");
    }

    public function kosongkanArsip()
    {
        if (! Schema::hasTable('activity_log_archives')) {
            return redirect()->route('admin.log.index');
        }

        $jumlah = ActivityLogArchive::count();
        ActivityLogArchive::query()->delete();

        ActivityLog::catat('hapus_arsip_log', "Mengosongkan {$jumlah} baris arsip log aktivitas.");

        return redirect()->route('admin.log.index', ['tampilan' => 'arsip'])
            ->with('ok', "Arsip log berhasil dikosongkan ({$jumlah} catatan dihapus permanen).");
    }
}
