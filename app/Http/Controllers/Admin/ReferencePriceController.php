<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commodity;
use App\Models\ReferencePrice;
use Illuminate\Http\Request;

class ReferencePriceController extends Controller
{
    public function index()
    {
        $acuan       = ReferencePrice::with('commodity')->orderBy('berlaku_mulai', 'desc')->get();
        $commodities = Commodity::aktif()->orderBy('nama')->get();

        return view('admin.reference-prices.index', compact('acuan', 'commodities'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'commodity_id'   => ['required', 'exists:commodities,id'],
            'jenis'          => ['required', 'in:produsen,konsumen'],
            'harga'          => ['required', 'numeric', 'min:1', 'max:999999999'],
            'berlaku_mulai'  => ['required', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'keterangan'     => ['nullable', 'string', 'max:255'],
        ]);

        ReferencePrice::create($data);

        return redirect()->route('admin.acuan.index')
            ->with('ok', 'Harga acuan HET/HAP berhasil ditambahkan.');
    }

    public function destroy(ReferencePrice $referencePrice)
    {
        $referencePrice->delete();

        return redirect()->route('admin.acuan.index')
            ->with('ok', 'Harga acuan HET/HAP berhasil dihapus.');
    }
}
