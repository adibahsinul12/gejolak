<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AlertReason;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\PriceAlert;
use App\Models\ReasonTemplate;
use App\Services\PriceSeriesService;
use App\Support\InputSanitizer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $tampilan = $request->input('tampilan') === 'bulanan' ? 'bulanan' : 'harian';
        $user = auth()->user();
        $allowedMarketIds = $user->role === 'enumerator' ? $user->allowedMarketIds() : null;
        $tanpaPasar = $user->role === 'enumerator' && empty($allowedMarketIds);

        if ($tanpaPasar) {
            return view('peringatan.index', [
                'tampilan'        => $tampilan,
                'jenis'           => session('jenis', 'konsumen'),
                'tanpaPasar'      => true,
                'markets'         => collect(),
                'commodities'     => collect(),
                'reasonTemplates' => collect(),
                'marketId'        => null,
                'commodityId'     => null,
                'metode'          => 'semua',
                'tingkat'         => 'semua',
                'statusAlasan'    => 'semua',
                'dari'            => null,
                'sampai'          => null,
                'alerts'          => null,
                'rekapBulanan'    => collect(),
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

        // Enumerator dibatasi ke pasar-pasar yang ditugaskan kepadanya
        $marketId = ($request->filled('market_id') && $markets->contains('id', (int) $request->input('market_id')))
            ? (int) $request->input('market_id')
            : (($user->role === 'enumerator' && $markets->count() === 1) ? (int) $markets->first()->id : null);

        $commodityId = $request->filled('commodity_id') && $commodities->contains('id', (int) $request->input('commodity_id'))
            ? (int) $request->input('commodity_id')
            : null;

        $metode = in_array($request->input('metode'), ['persen', 'zscore', 'isolation_forest'], true)
            ? $request->input('metode')
            : 'semua';

        $tingkat = in_array($request->input('tingkat'), ['sedang', 'tinggi'], true)
            ? $request->input('tingkat')
            : 'semua';

        $statusAlasan = in_array($request->input('status_alasan'), ['belum', 'sudah'], true)
            ? $request->input('status_alasan')
            : 'semua';

        $dari   = InputSanitizer::tanggal($request->input('dari'));
        $sampai = InputSanitizer::tanggal($request->input('sampai'));

        // Query dasar peringatan terfilter (muat reasons.priceAlert untuk cegah N+1 pada AlertReasonPolicy)
        $baseQuery = PriceAlert::with(['commodity', 'market', 'reasons.reasonTemplate', 'reasons.user', 'reasons.priceAlert'])
            ->where('jenis', $jenis)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('market_id', $allowedMarketIds))
            ->when($marketId, fn ($q) => $q->where('market_id', $marketId))
            ->when($commodityId, fn ($q) => $q->where('commodity_id', $commodityId))
            ->when($metode !== 'semua', fn ($q) => $q->where('metode', $metode))
            ->when($tingkat !== 'semua', fn ($q) => $q->where('tingkat', $tingkat))
            ->when($statusAlasan === 'belum', fn ($q) => $q->doesntHave('reasons'))
            ->when($statusAlasan === 'sudah', fn ($q) => $q->has('reasons'))
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai));

        $reasonTemplates = ReasonTemplate::where('aktif', true)->orderBy('id')->get();

        if ($tampilan === 'bulanan') {
            $semua = (clone $baseQuery)->orderBy('tanggal', 'desc')->get();
            $rekapBulanan = $semua
                ->groupBy(fn (PriceAlert $a) => $a->tanggal->format('Y-m').'|'.$a->market_id.'|'.$a->commodity_id)
                ->map(function ($items) {
                    /** @var PriceAlert $first */
                    $first = $items->first();
                    $ym = $first->tanggal->format('Y-m');
                    $dt = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();

                    return [
                        'ym'             => $ym,
                        'bulan_label'    => PriceSeriesService::BULAN[$dt->month].' '.$dt->year,
                        'awal'           => $dt->copy()->startOfMonth()->format('Y-m-d'),
                        'akhir'          => $dt->copy()->endOfMonth()->format('Y-m-d'),
                        'market_id'      => $first->market_id,
                        'market_nama'    => $first->market?->nama ?? '-',
                        'commodity_id'   => $first->commodity_id,
                        'commodity_nama' => $first->commodity?->nama ?? '-',
                        'total'          => $items->count(),
                        'tinggi'         => $items->where('tingkat', 'tinggi')->count(),
                        'sedang'         => $items->where('tingkat', 'sedang')->count(),
                        'beralasan'      => $items->filter(fn (PriceAlert $a) => $a->reasons->isNotEmpty())->count(),
                        'metode_list'    => $items->pluck('metode')->unique()->values()->all(),
                    ];
                })
                ->sortByDesc(fn ($r) => $r['ym'].'|'.$r['total'])
                ->values();

            return view('peringatan.index', [
                'tampilan'        => 'bulanan',
                'jenis'           => $jenis,
                'tanpaPasar'      => false,
                'markets'         => $markets,
                'commodities'     => $commodities,
                'reasonTemplates' => $reasonTemplates,
                'marketId'        => $marketId,
                'commodityId'     => $commodityId,
                'metode'          => $metode,
                'tingkat'         => $tingkat,
                'statusAlasan'    => $statusAlasan,
                'dari'            => $dari,
                'sampai'          => $sampai,
                'alerts'          => null,
                'rekapBulanan'    => $rekapBulanan,
            ]);
        }

        $alerts = $baseQuery
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('peringatan.index', [
            'tampilan'        => 'harian',
            'jenis'           => $jenis,
            'tanpaPasar'      => false,
            'markets'         => $markets,
            'commodities'     => $commodities,
            'reasonTemplates' => $reasonTemplates,
            'marketId'        => $marketId,
            'commodityId'     => $commodityId,
            'metode'          => $metode,
            'tingkat'         => $tingkat,
            'statusAlasan'    => $statusAlasan,
            'dari'            => $dari,
            'sampai'          => $sampai,
            'alerts'          => $alerts,
            'rekapBulanan'    => collect(),
        ]);
    }

    public function storeReason(Request $request, PriceAlert $priceAlert)
    {
        Gate::authorize('createReason', $priceAlert);
        $user = $request->user();

        $data = $request->validate([
            'reason_template_id' => ['nullable', Rule::exists('reason_templates', 'id')->where('aktif', true)],
            'catatan'            => ['nullable', 'string', 'max:1000'],
        ]);

        $catatan = isset($data['catatan']) ? trim($data['catatan']) : '';
        $templateId = $data['reason_template_id'] ?? null;

        if (! $templateId && $catatan === '') {
            return back()
                ->withErrors(['alasan' => 'Pilih template alasan atau tulis catatan manual.'])
                ->withInput();
        }

        AlertReason::create([
            'price_alert_id'     => $priceAlert->id,
            'reason_template_id' => $templateId ?: null,
            'catatan'            => $catatan !== '' ? $catatan : null,
            'user_id'            => $user->id,
        ]);

        ActivityLog::catat('isi_alasan', "Mencatat alasan untuk peringatan #{$priceAlert->id}.");

        return back()->with('ok', 'Alasan perubahan harga berhasil dicatat.');
    }

    public function destroyReason(Request $request, AlertReason $alertReason)
    {
        Gate::authorize('delete', $alertReason);

        $reasonId = $alertReason->id;
        $alertId = $alertReason->price_alert_id;
        $alertReason->delete();

        ActivityLog::catat('hapus_alasan', "Menghapus alasan #{$reasonId} pada peringatan #{$alertId}.");

        return back()->with('ok', 'Alasan perubahan harga berhasil dihapus.');
    }
}
