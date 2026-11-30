<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

        return view('admin.thresholds.index', compact('commodities'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'ambang'          => ['required', 'array'],
            'ambang.*.persen' => ['required', 'numeric', 'min:0.5', 'max:100'],
            'ambang.*.aktif'  => ['nullable', 'boolean'],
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
        });

        return redirect()->route('admin.ambang.index')
            ->with('ok', 'Pengaturan ambang gejolak berhasil disimpan.');
    }
}
