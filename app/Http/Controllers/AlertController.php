<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AlertReason;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\PriceAlert;
use App\Models\ReasonTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $tanpaPasar = $user->role === 'enumerator' && ! $user->market_id;

        if ($tanpaPasar) {
            return view('peringatan.index', [
                'jenis'           => session('jenis', 'konsumen'),
                'tanpaPasar'      => true,
                'markets'         => collect(),
                'commodities'     => collect(),
                'reasonTemplates' => collect(),
                'marketId'        => null,
                'commodityId'     => null,
                'metode'          => 'semua',
                'tingkat'         => 'semua',
                'dari'            => null,
                'sampai'          => null,
                'alerts'          => null,
            ]);
        }

        $jenis = ($user->role === 'enumerator' && $user->market)
            ? $user->market->jenis
            : session('jenis', 'konsumen');

        $markets = Market::aktif()->where('jenis', $jenis)
            ->when($user->role === 'enumerator' && $user->market_id, fn ($q) => $q->where('id', $user->market_id))
            ->orderBy('nama')->get();

        $commodities = Commodity::aktif()->untukJenis($jenis)->where('dipantau', true)->orderBy('nama')->get();

        // Enumerator selalu terkunci ke pasarnya sendiri
        $marketId = $user->role === 'enumerator'
            ? (int) $user->market_id
            : ($request->filled('market_id') && $markets->contains('id', (int) $request->input('market_id'))
                ? (int) $request->input('market_id')
                : null);

        $commodityId = $request->filled('commodity_id') && $commodities->contains('id', (int) $request->input('commodity_id'))
            ? (int) $request->input('commodity_id')
            : null;

        $metode = in_array($request->input('metode'), ['persen', 'zscore', 'isolation_forest'], true)
            ? $request->input('metode')
            : 'semua';

        $tingkat = in_array($request->input('tingkat'), ['sedang', 'tinggi'], true)
            ? $request->input('tingkat')
            : 'semua';

        $dari   = $request->input('dari');
        $sampai = $request->input('sampai');

        // Eager load relasi alasan agar tidak terjadi N+1 query
        $alerts = PriceAlert::with(['commodity', 'market', 'reasons.reasonTemplate', 'reasons.user'])
            ->where('jenis', $jenis)
            ->when($marketId, fn ($q) => $q->where('market_id', $marketId))
            ->when($commodityId, fn ($q) => $q->where('commodity_id', $commodityId))
            ->when($metode !== 'semua', fn ($q) => $q->where('metode', $metode))
            ->when($tingkat !== 'semua', fn ($q) => $q->where('tingkat', $tingkat))
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $reasonTemplates = ReasonTemplate::where('aktif', true)->orderBy('id')->get();

        return view('peringatan.index', [
            'jenis'           => $jenis,
            'tanpaPasar'      => false,
            'markets'         => $markets,
            'commodities'     => $commodities,
            'reasonTemplates' => $reasonTemplates,
            'marketId'        => $marketId,
            'commodityId'     => $commodityId,
            'metode'          => $metode,
            'tingkat'         => $tingkat,
            'dari'            => $dari,
            'sampai'          => $sampai,
            'alerts'          => $alerts,
        ]);
    }

    public function storeReason(Request $request, PriceAlert $priceAlert)
    {
        $user = $request->user();

        // Enumerator hanya boleh mengisi alasan untuk peringatan di pasarnya sendiri
        if ($user->role === 'enumerator' && (int) $priceAlert->market_id !== (int) $user->market_id) {
            abort(403, 'Anda tidak diizinkan mengisi alasan untuk peringatan pasar lain.');
        }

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
        $user = $request->user();
        $alert = $alertReason->priceAlert;

        if ($user->role === 'enumerator' && (! $alert || (int) $alert->market_id !== (int) $user->market_id)) {
            abort(403, 'Anda tidak diizinkan menghapus alasan untuk peringatan pasar lain.');
        }

        $reasonId = $alertReason->id;
        $alertId = $alertReason->price_alert_id;
        $alertReason->delete();

        ActivityLog::catat('hapus_alasan', "Menghapus alasan #{$reasonId} pada peringatan #{$alertId}.");

        return back()->with('ok', 'Alasan perubahan harga berhasil dihapus.');
    }
}
