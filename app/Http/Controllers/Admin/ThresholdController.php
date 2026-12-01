<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\Commodity;
use App\Models\Threshold;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ThresholdController extends Controller
{
    public function index()
    {
        $commodities = Commodity::where('dipantau', true)
            ->with('threshold')
            ->orderBy('nama')
            ->get();

        $zscoreJendela        = (int) AppSetting::getValue('zscore_jendela', config('harpa.zscore_jendela', 7));
        $iforestContamination = (float) AppSetting::getValue('iforest_contamination', 0.05);
        $iforestMinRows       = (int) AppSetting::getValue('iforest_min_rows', 30);

        return view('admin.thresholds.index', compact(
            'commodities',
            'zscoreJendela',
            'iforestContamination',
            'iforestMinRows'
        ));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'ambang'                => ['required', 'array'],
            'ambang.*.persen'       => ['required', 'numeric', 'min:0.5', 'max:100'],
            'ambang.*.aktif'        => ['nullable', 'boolean'],
            'zscore_jendela'        => ['nullable', 'integer', 'in:7,14'],
            'iforest_contamination' => ['nullable', 'numeric', 'min:0.01', 'max:0.20'],
            'iforest_min_rows'      => ['nullable', 'integer', 'min:10', 'max:100'],
        ], [
            'ambang.*.persen.min' => 'Nilai ambang minimal 0,5%.',
            'ambang.*.persen.max' => 'Nilai ambang maksimal 100%.',
        ]);

        // Ambil hanya ID komoditas yang memang berstatus dipantau
        $validIds = Commodity::where('dipantau', true)->pluck('id')->all();

        DB::transaction(function () use ($data, $validIds) {
            foreach ($data['ambang'] as $commodityId => $item) {
                if (! in_array((int) $commodityId, $validIds, true)) {
                    continue;
                }

                Threshold::updateOrCreate(
                    ['commodity_id' => (int) $commodityId],
                    [
                        'persen' => round((float) $item['persen'], 2),
                        'aktif'  => ! empty($item['aktif']),
                    ]
                );
            }

            if (isset($data['zscore_jendela'])) {
                AppSetting::setValue('zscore_jendela', (int) $data['zscore_jendela']);
            }
            if (isset($data['iforest_contamination'])) {
                AppSetting::setValue('iforest_contamination', round((float) $data['iforest_contamination'], 3));
            }
            if (isset($data['iforest_min_rows'])) {
                AppSetting::setValue('iforest_min_rows', (int) $data['iforest_min_rows']);
            }
        });

        ActivityLog::catat('ubah_ambang', 'Memperbarui pengaturan ambang gejolak dan parameter deteksi.');

        return redirect()->route('admin.ambang.index')
            ->with('ok', 'Pengaturan ambang gejolak dan parameter deteksi berhasil disimpan.');
    }
}
