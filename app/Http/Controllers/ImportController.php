<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Import;
use App\Models\Market;
use App\Models\Price;
use App\Services\PriceSheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImportController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $imports = Import::with(['market', 'user'])
            ->when($user->role === 'enumerator', fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->get();

        return view('import.index', compact('imports'));
    }

    public function create()
    {
        $jenis = session('jenis', 'konsumen');
        $user  = auth()->user();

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

        $pasar = Market::findOrFail($data['market_id']);
        if ($pasar->jenis !== $data['jenis']) {
            return back()->withErrors(['market_id' => 'Pasar yang dipilih tidak sesuai dengan jenis harga.'])->withInput();
        }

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

        $sudahAda = Price::where('jenis', $data['jenis'])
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
            'hasil'     => $hasil,
            'pasar'     => $pasar,
            'jenis'     => $data['jenis'],
            'namaFile'  => $berkas->getClientOriginalName(),
            'sudahAda'  => $sudahAda,
            'contoh'    => array_slice($hasil['rows'], 0, 10),
            'komoditas' => Commodity::pluck('nama', 'id'),
        ]);
    }

    public function store(PriceSheetReader $reader)
    {
        $draft = session('import_draft');

        if (! $draft || ! Storage::exists($draft['path'])) {
            return redirect()->route('import.create')
                ->withErrors(['berkas' => 'Sesi impor berakhir. Silakan unggah berkas kembali.']);
        }

        $hasil = $reader->read(Storage::path($draft['path']), $draft['jenis']);

        if (empty($hasil['rows'])) {
            return redirect()->route('import.create')
                ->withErrors(['berkas' => 'Tidak ada harga yang dapat disimpan.']);
        }

        $rows  = collect($hasil['rows']);
        $awal  = $hasil['ringkasan']['tanggal_awal'];
        $akhir = $hasil['ringkasan']['tanggal_akhir'];

        // Cari harga yang sudah ada pada periode ini, supaya tahu mana yang baru dan mana yang diperbarui
        $ada = Price::where('jenis', $draft['jenis'])
            ->where('market_id', $draft['market_id'])
            ->whereBetween('tanggal', [$awal, $akhir])
            ->get(['tanggal', 'commodity_id'])
            ->map(fn ($p) => $p->tanggal->format('Y-m-d').'|'.$p->commodity_id)
            ->flip();

        $diperbarui = $rows->filter(fn ($r) => isset($ada[$r['tanggal'].'|'.$r['commodity_id']]))->count();
        $baru       = $rows->count() - $diperbarui;

        $import = DB::transaction(function () use ($draft, $hasil, $rows, $awal, $akhir, $baru, $diperbarui) {
            $import = Import::create([
                'nama_file'     => $draft['nama_file'],
                'jenis'         => $draft['jenis'],
                'market_id'     => $draft['market_id'],
                'user_id'       => auth()->id(),
                'periode_mulai' => $awal,
                'periode_akhir' => $akhir,
                'jumlah_baris'  => $rows->count(),
                'status'        => 'selesai',
                'catatan'       => "Baru: {$baru}, diperbarui: {$diperbarui}. ".implode(' ', $hasil['peringatan']),
            ]);

            $now  = now();
            $data = $rows->map(fn ($r) => [
                'tanggal'      => $r['tanggal'],
                'commodity_id' => $r['commodity_id'],
                'jenis'        => $draft['jenis'],
                'market_id'    => $draft['market_id'],
                'harga'        => $r['harga'],
                'sumber'       => 'impor',
                'import_id'    => $import->id,
                'created_at'   => $now,
                'updated_at'   => $now,
            ])->all();

            foreach (array_chunk($data, 500) as $bagian) {
                Price::upsert(
                    $bagian,
                    ['tanggal', 'commodity_id', 'jenis', 'market_id'],
                    ['harga', 'sumber', 'import_id', 'updated_at']
                );
            }

            return $import;
        });

        Storage::delete($draft['path']);
        session()->forget('import_draft');

        return redirect()->route('import.index')
            ->with('ok', "Impor selesai: {$baru} harga baru dan {$diperbarui} harga diperbarui.");
    }

    public function batal()
    {
        $draft = session('import_draft');
        if ($draft) {
            Storage::delete($draft['path']);
            session()->forget('import_draft');
        }

        return redirect()->route('import.create')->with('ok', 'Impor dibatalkan.');
    }

    // Membatalkan impor yang sudah tersimpan: menghapus harga yang dibuat oleh impor itu.
    public function undo(Import $import)
    {
        $user = auth()->user();
        abort_if($user->role === 'enumerator' && $import->user_id !== $user->id, 403);

        if ($import->status === 'dibatalkan') {
            return back()->withErrors(['impor' => 'Impor ini sudah dibatalkan.']);
        }

        $dihapus = DB::transaction(function () use ($import) {
            $jumlah = Price::where('import_id', $import->id)->delete();
            $import->update(['status' => 'dibatalkan']);

            return $jumlah;
        });

        return back()->with('ok', "Impor dibatalkan. {$dihapus} harga dihapus.");
    }
}
