<?php

namespace App\Http\Controllers;

use App\Models\Market;
use App\Services\PriceSheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImportController extends Controller
{
    public function create()
    {
        $jenis = session('jenis', 'konsumen');
        $user  = auth()->user();

        // Admin boleh memilih semua pasar jenis ini, enumerator hanya pasarnya sendiri.
        $markets = Market::aktif()->where('jenis', $jenis)
            ->when($user->role === 'enumerator' && $user->market_id, fn ($q) => $q->where('id', $user->market_id))
            ->orderBy('nama')->get();

        return view('import.create', compact('jenis', 'markets'));
    }

    public function preview(Request $request, PriceSheetReader $reader)
    {
        $data = $request->validate([
            'jenis'     => ['required', 'in:produsen,konsumen'],
            'market_id' => ['required', 'exists:markets,id'],
            'berkas'    => ['required', 'file', 'mimes:xls,xlsx', 'max:10240'],
        ]);

        // Pastikan pasar sesuai jenis
        $pasar = Market::findOrFail($data['market_id']);
        if ($pasar->jenis !== $data['jenis']) {
            return back()->withErrors(['market_id' => 'Pasar yang dipilih tidak sesuai dengan jenis harga.'])->withInput();
        }

        // Simpan sementara
        $berkas = $request->file('berkas');
        $path   = $berkas->storeAs('imports_tmp', now()->format('YmdHis').'_'.auth()->id().'.'.$berkas->getClientOriginalExtension());

        try {
            $hasil = $reader->read(Storage::path($path), $data['jenis']);
        } catch (\Throwable $e) {
            Storage::delete($path);
            return back()->withErrors(['berkas' => 'Berkas tidak dapat dibaca: '.$e->getMessage()])->withInput();
        }

        if (empty($hasil['rows'])) {
            Storage::delete($path);
            return back()->withErrors(['berkas' => 'Tidak ada harga yang dapat dibaca dari berkas ini. Periksa nama kolom komoditas.'])->withInput();
        }

        // Hitung data yang sudah ada (akan diperbarui) dan yang baru
        $sudahAda = \App\Models\Price::where('jenis', $data['jenis'])
            ->where('market_id', $data['market_id'])
            ->whereBetween('tanggal', [$hasil['ringkasan']['tanggal_awal'], $hasil['ringkasan']['tanggal_akhir']])
            ->count();

        session(['import_draft' => [
            'path'      => $path,
            'nama_file' => $berkas->getClientOriginalName(),
            'jenis'     => $data['jenis'],
            'market_id' => $data['market_id'],
        ]]);

        return view('import.preview', [
            'hasil'    => $hasil,
            'pasar'    => $pasar,
            'jenis'    => $data['jenis'],
            'namaFile' => $berkas->getClientOriginalName(),
            'sudahAda' => $sudahAda,
            'contoh'   => array_slice($hasil['rows'], 0, 10),
            'komoditas'=> \App\Models\Commodity::pluck('nama', 'id'),
        ]);
    }

    // Penyimpanan ke database dibuat di Bagian 2.5
    public function batal()
    {
        $draft = session('import_draft');
        if ($draft) {
            Storage::delete($draft['path']);
            session()->forget('import_draft');
        }

        return redirect()->route('import.create')->with('ok', 'Impor dibatalkan.');
    }
}