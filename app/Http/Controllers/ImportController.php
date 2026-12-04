<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Commodity;
use App\Models\Import;
use App\Models\Market;
use App\Models\Price;
use App\Models\Threshold;
use App\Models\User;
use App\Services\GejolakService;
use App\Services\PriceSheetReader;
use App\Support\InputSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ImportController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $imports = Import::with(['market', 'user'])
            ->withCount('prices') // hitung harga yang masih dimiliki tanpa N+1 query
            ->when($user->role === 'enumerator', fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('import.index', compact('imports'));
    }

    public function create()
    {
        $user = auth()->user();
        $allowedIds = $user->role === 'enumerator' ? $user->allowedMarketIds() : null;
        $tanpaPasar = $user->role === 'enumerator' && empty($allowedIds);

        if ($tanpaPasar) {
            return view('import.create', [
                'jenis'      => session('jenis', 'konsumen'),
                'markets'    => collect(),
                'tanpaPasar' => true,
            ]);
        }

        // Enumerator dikunci pada pasar-pasar dan jenis yang ditugaskan kepadanya
        if ($user->role === 'enumerator') {
            $allowedJenis = $user->allowedJenis();
            $jenis = count($allowedJenis) === 1
                ? $allowedJenis[0]
                : session('jenis', $allowedJenis[0] ?? 'konsumen');
            $markets = Market::aktif()->where('jenis', $jenis)->whereIn('id', $allowedIds)->orderBy('nama')->get();
        } else {
            $jenis = session('jenis', 'konsumen');
            $markets = Market::aktif()->where('jenis', $jenis)->orderBy('nama')->get();
        }

        return view('import.create', [
            'jenis'      => $jenis,
            'markets'    => $markets,
            'tanpaPasar' => false,
        ]);
    }

    public function preview(Request $request, PriceSheetReader $reader)
    {
        $user = auth()->user();

        // Validasi hak akses enumerator di sisi server sebelum memproses berkas
        if ($user->role === 'enumerator') {
            $allowedIds = $user->allowedMarketIds();
            if (empty($allowedIds)) {
                return back()->withErrors(['market_id' => 'Akun belum memiliki pasar. Hubungi admin.']);
            }

            $reqMarketId = $request->filled('market_id') ? (int) $request->input('market_id') : $allowedIds[0];
            if (! in_array($reqMarketId, $allowedIds, true)) {
                abort(403, 'Anda tidak diizinkan mengimpor data untuk pasar lain.');
            }

            $pasarUser = Market::findOrFail($reqMarketId);
            if ($request->filled('jenis') && $request->input('jenis') !== $pasarUser->jenis) {
                abort(403, 'Anda tidak diizinkan mengimpor data untuk jenis harga lain.');
            }

            // Paksa market_id dan jenis mengikuti pasar yang diizinkan untuk enumerator
            $request->merge([
                'market_id' => $pasarUser->id,
                'jenis'     => $pasarUser->jenis,
            ]);
        }

        $data = $request->validate([
            'jenis'     => ['required', 'in:produsen,konsumen'],
            'market_id' => ['required', 'integer', Rule::exists('markets', 'id')->where('aktif', true)],
            'berkas'    => ['required', 'file', 'mimes:xls,xlsx', 'max:10240'],
        ]);

        $pasar = Market::findOrFail($data['market_id']);
        if ($pasar->jenis !== $data['jenis']) {
            return back()->withErrors(['market_id' => 'Pasar yang dipilih tidak sesuai dengan jenis harga.'])->withInput();
        }

        // Hapus berkas draft lama dari sesi sebelumnya agar folder sementara tidak menumpuk
        $draftLama = session('import_draft');
        if ($draftLama && ! empty($draftLama['path']) && Storage::exists($draftLama['path'])) {
            Storage::delete($draftLama['path']);
        }
        session()->forget('import_draft');

        $berkas = $request->file('berkas');
        $ekstensi = strtolower((string) ($berkas->extension() ?: $berkas->getClientOriginalExtension()));
        if (! in_array($ekstensi, ['xls', 'xlsx'], true)) {
            $ekstensi = 'xlsx';
        }
        $path = $berkas->storeAs('imports_tmp', now()->format('YmdHis').'_'.auth()->id().'_'.uniqid().'.'.$ekstensi);

        try {
            $hasil = $reader->read(Storage::path($path), $data['jenis']);
        } catch (\Throwable $e) {
            Storage::delete($path);
            Log::warning('Gagal membaca berkas impor pada tahap preview.', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return back()->withErrors(['berkas' => 'Berkas Excel tidak dapat dibaca. Pastikan berkas tidak rusak dan berformat .xls atau .xlsx yang valid.'])->withInput();
        }

        $adaLembarValid = collect($hasil['lembar'])->contains(fn ($l) => $l['valid'] && $l['jumlah_harga'] > 0);
        if (! $adaLembarValid) {
            Storage::delete($path);

            return back()->withErrors(['berkas' => 'Tidak ada harga yang dapat dibaca dari berkas ini. Periksa format header (No, Tanggal) dan nama kolom komoditas.'])->withInput();
        }

        $sudahAda = 0;
        if ($hasil['ringkasan']['tanggal_awal'] && $hasil['ringkasan']['tanggal_akhir']) {
            $sudahAda = Price::where('jenis', $data['jenis'])
                ->where('market_id', $data['market_id'])
                ->whereBetween('tanggal', [$hasil['ringkasan']['tanggal_awal'], $hasil['ringkasan']['tanggal_akhir']])
                ->count();
        }

        session(['import_draft' => [
            'path'      => $path,
            'nama_file' => $berkas->getClientOriginalName(),
            'jenis'     => $data['jenis'],
            'market_id' => (int) $data['market_id'],
        ]]);

        // Validasi pasar (#19): beri peringatan bila nama enumerator di header Excel tidak cocok dengan pemegang pasar
        $peringatanPasar = null;
        $lembarUtama = collect($hasil['lembar'])->firstWhere('terpilih_default', true);
        $metaUtama   = $lembarUtama ? ($hasil['meta'][$lembarUtama['nama_lembar']] ?? null) : null;
        $namaHeader  = trim((string) ($metaUtama['enumerator'] ?? $metaUtama['nama'] ?? ''));

        if ($namaHeader !== '') {
            $pemegangPasar = User::where('role', 'enumerator')
                ->where('market_id', $pasar->id)
                ->pluck('name')
                ->all();

            if (! empty($pemegangPasar)) {
                $cocok = false;
                $normHeader = mb_strtolower($namaHeader);
                foreach ($pemegangPasar as $namaPemegang) {
                    $normPemegang = mb_strtolower(trim($namaPemegang));
                    if ($normPemegang !== '' && (str_contains($normHeader, $normPemegang) || str_contains($normPemegang, $normHeader))) {
                        $cocok = true;
                        break;
                    }
                }

                if (! $cocok) {
                    $peringatanPasar = "Nama enumerator pada header berkas (\"{$namaHeader}\") tidak cocok dengan enumerator pemegang pasar \"{$pasar->nama}\" ("
                        .implode(', ', $pemegangPasar).'). Pastikan pasar yang dipilih sudah benar sebelum menyimpan.';
                }
            }
        }

        // Kumpulkan semua baris dari lembar valid agar pilihan bulan juga mencakup berkas 2 bulan dalam 1/beberapa sheet
        $semuaBarisValid = [];
        $previewExcelPerKomoditas = [];
        foreach ($hasil['lembar'] as $l) {
            if ($l['valid'] && ! empty($l['baris_harga'])) {
                foreach ($l['baris_harga'] as $r) {
                    $semuaBarisValid[] = $r;
                    $cid = (int) $r['commodity_id'];
                    $previewExcelPerKomoditas[$cid][] = [
                        't' => (string) $r['tanggal'],
                        'h' => round((float) $r['harga']),
                        's' => (string) $l['nama_lembar'],
                    ];
                }
            }
        }
        $ringkasBulan = $reader->ringkasBulanan($semuaBarisValid);

        $komoditasMap = Commodity::pluck('nama', 'id');
        $previewKomoditasIds = array_keys($previewExcelPerKomoditas);
        usort($previewKomoditasIds, fn ($a, $b) => strcmp((string) ($komoditasMap[$a] ?? $a), (string) ($komoditasMap[$b] ?? $b)));

        // Query ringan historis pasar untuk tab Banding Mingguan, Bulanan, dan Tahunan (tanpa Python)
        $previewHistoris = [];
        $previewAmbang = [];
        if (! empty($previewKomoditasIds)) {
            $thresholds = Threshold::whereIn('commodity_id', $previewKomoditasIds)
                ->where('aktif', true)
                ->pluck('persen', 'commodity_id');

            foreach ($previewKomoditasIds as $cid) {
                $namaKom = (string) ($komoditasMap[$cid] ?? '');
                $previewAmbang[$cid] = $thresholds->has($cid)
                    ? (float) $thresholds[$cid]
                    : (float) config('harpa.ambang.'.$namaKom, config('harpa.ambang_default', 10));
            }

            $histPrices = Price::where('jenis', $data['jenis'])
                ->where('market_id', $pasar->id)
                ->whereIn('commodity_id', $previewKomoditasIds)
                ->orderBy('tanggal')
                ->get(['commodity_id', 'tanggal', 'harga']);

            $accBulan = [];
            $accTahun = [];
            $accMinggu = [];

            foreach ($histPrices as $hp) {
                $cid = (int) $hp->commodity_id;
                $harga = (float) $hp->harga;
                $ym = $hp->tanggal->format('Y-m');
                $th = $hp->tanggal->format('Y');
                $mgg = (int) ceil($hp->tanggal->day / 7);

                $accBulan[$cid][$ym]['s'] = ($accBulan[$cid][$ym]['s'] ?? 0.0) + $harga;
                $accBulan[$cid][$ym]['n'] = ($accBulan[$cid][$ym]['n'] ?? 0) + 1;

                $accTahun[$cid][$th]['s'] = ($accTahun[$cid][$th]['s'] ?? 0.0) + $harga;
                $accTahun[$cid][$th]['n'] = ($accTahun[$cid][$th]['n'] ?? 0) + 1;

                $accMinggu[$cid][$ym][$mgg]['s'] = ($accMinggu[$cid][$ym][$mgg]['s'] ?? 0.0) + $harga;
                $accMinggu[$cid][$ym][$mgg]['n'] = ($accMinggu[$cid][$ym][$mgg]['n'] ?? 0) + 1;
            }

            foreach ($previewKomoditasIds as $cid) {
                $bulanan = [];
                foreach (($accBulan[$cid] ?? []) as $ym => $v) {
                    $bulanan[$ym] = round($v['s'] / max(1, $v['n']));
                }
                $tahunan = [];
                foreach (($accTahun[$cid] ?? []) as $th => $v) {
                    $tahunan[$th] = round($v['s'] / max(1, $v['n']));
                }
                $mingguan = [];
                foreach (($accMinggu[$cid] ?? []) as $ym => $perMgg) {
                    foreach ($perMgg as $mgg => $v) {
                        $mingguan[$ym][$mgg] = round($v['s'] / max(1, $v['n']));
                    }
                }

                $previewHistoris[$cid] = [
                    'bulanan'  => $bulanan,
                    'tahunan'  => $tahunan,
                    'mingguan' => $mingguan,
                ];
            }
        }

        $previewChartPayload = [
            'komoditas' => collect($previewKomoditasIds)->map(fn ($id) => [
                'id'     => $id,
                'nama'   => (string) ($komoditasMap[$id] ?? ('Komoditas #'.$id)),
                'ambang' => $previewAmbang[$id] ?? 10.0,
            ])->values()->all(),
            'excel'     => $previewExcelPerKomoditas,
            'historis'  => $previewHistoris,
        ];

        return view('import.preview', [
            'hasil'               => $hasil,
            'ringkasBulan'        => $ringkasBulan,
            'pasar'               => $pasar,
            'jenis'               => $data['jenis'],
            'namaFile'            => $berkas->getClientOriginalName(),
            'sudahAda'            => $sudahAda,
            'peringatanPasar'     => $peringatanPasar,
            'contoh'              => array_slice($hasil['rows'], 0, 10),
            'komoditas'           => $komoditasMap,
            'previewChartPayload' => $previewChartPayload,
        ]);
    }

    public function store(Request $request, PriceSheetReader $reader)
    {
        $user = auth()->user();

        if ($user->role === 'enumerator' && empty($user->allowedMarketIds())) {
            return redirect()->route('import.create')
                ->withErrors(['market_id' => 'Akun belum memiliki pasar. Hubungi admin.']);
        }

        $draft = session('import_draft');

        if (! $draft || empty($draft['path']) || ! Storage::exists($draft['path'])) {
            return redirect()->route('import.create')
                ->withErrors(['berkas' => 'Sesi impor berakhir atau sudah diproses. Silakan unggah berkas kembali.']);
        }

        // Validasi ulang hak akses enumerator terhadap draft yang tersimpan di sesi
        if ($user->role === 'enumerator') {
            if (! $user->hasMarketAccess((int) $draft['market_id'])) {
                abort(403, 'Anda tidak diizinkan menyimpan impor untuk pasar atau jenis harga lain.');
            }
            $pasarUser = Market::findOrFail($draft['market_id']);
            if ($draft['jenis'] !== $pasarUser->jenis) {
                abort(403, 'Anda tidak diizinkan menyimpan impor untuk pasar atau jenis harga lain.');
            }
        }

        $lembarInput = $request->input('lembar');
        if (! is_array($lembarInput) || count($lembarInput) === 0) {
            return redirect()->route('import.create')
                ->withErrors(['lembar' => 'Pilih minimal satu lembar yang valid untuk diimpor.']);
        }

        $lembarDipilih = array_values(array_filter(
            $lembarInput,
            fn ($item) => is_string($item) && trim($item) !== '' && mb_strlen($item) <= 100
        ));
        if (count($lembarDipilih) === 0) {
            return redirect()->route('import.create')
                ->withErrors(['lembar' => 'Pilih minimal satu lembar yang valid untuk diimpor.']);
        }

        try {
            $hasil = $reader->read(Storage::path($draft['path']), $draft['jenis'], $lembarDipilih);
        } catch (\Throwable $e) {
            Storage::delete($draft['path']);
            session()->forget('import_draft');
            Log::warning('Gagal membaca berkas impor saat menyimpan.', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return redirect()->route('import.create')
                ->withErrors(['berkas' => 'Berkas Excel tidak dapat dibaca saat menyimpan. Silakan unggah ulang berkas yang valid.']);
        }

        if (empty($hasil['rows'])) {
            return redirect()->route('import.create')
                ->withErrors(['berkas' => 'Tidak ada harga yang dapat disimpan dari lembar yang dipilih.']);
        }

        $rows = collect($hasil['rows']);

        // Jika pengguna memilih filter bulan tertentu (mis. berkas gabungan 30+30 hari 2 bulan), saring per YYYY-MM
        if ($request->boolean('filter_bulan_aktif') || $request->has('bulan')) {
            $bulanDipilih = array_values(array_filter(
                array_map(fn ($b) => InputSanitizer::bulan($b), (array) $request->input('bulan', []))
            ));

            if (count($bulanDipilih) === 0) {
                return redirect()->route('import.create')
                    ->withErrors(['bulan' => 'Pilih minimal satu bulan untuk diimpor.']);
            }

            $rows = $rows->filter(fn ($r) => in_array(substr((string) $r['tanggal'], 0, 7), $bulanDipilih, true))->values();

            if ($rows->isEmpty()) {
                return redirect()->route('import.create')
                    ->withErrors(['bulan' => 'Tidak ada data harga pada bulan yang dipilih.']);
            }
        }

        $awal  = $rows->min('tanggal');
        $akhir = $rows->max('tanggal');

        // Cari harga yang sudah ada pada periode ini agar tahu mana yang baru dan mana yang diperbarui
        $ada = Price::where('jenis', $draft['jenis'])
            ->where('market_id', $draft['market_id'])
            ->whereBetween('tanggal', [$awal, $akhir])
            ->get(['tanggal', 'commodity_id'])
            ->map(fn ($p) => $p->tanggal->format('Y-m-d').'|'.$p->commodity_id)
            ->flip();

        $diperbarui = $rows->filter(fn ($r) => isset($ada[$r['tanggal'].'|'.$r['commodity_id']]))->count();
        $baru       = $rows->count() - $diperbarui;
        $dilewati   = ($hasil['duplikat_sama'] ?? 0) + ($hasil['duplikat_konflik'] ?? 0);

        DB::transaction(function () use ($draft, $hasil, $rows, $awal, $akhir, $baru, $diperbarui, $dilewati) {
            $import = Import::create([
                'nama_file'       => $draft['nama_file'],
                'jenis'           => $draft['jenis'],
                'market_id'       => $draft['market_id'],
                'user_id'         => auth()->id(),
                'periode_mulai'   => $awal,
                'periode_akhir'   => $akhir,
                'jumlah_baris'    => $rows->count(),
                'jumlah_dilewati' => $dilewati,
                'status'          => 'selesai',
                'catatan'         => "Baru: {$baru}, diperbarui: {$diperbarui}. ".implode(' ', $hasil['peringatan']),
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
        });

        // Hapus berkas sementara & kunci sesi segera setelah transaksi berhasil (cegah double-submit)
        Storage::delete($draft['path']);
        session()->forget('import_draft');

        ActivityLog::catat('impor_excel', "Impor {$draft['nama_file']} ({$draft['jenis']}): {$baru} baru, {$diperbarui} diperbarui.");

        // Jalankan deteksi gejolak otomatis tanpa menggagalkan transaksi impor bila terjadi kendala
        try {
            app(GejolakService::class)->deteksi('semua', $draft['jenis'], (int) $draft['market_id']);
        } catch (\Throwable $e) {
            Log::warning('Deteksi gejolak otomatis gagal setelah impor: '.$e->getMessage());
        }

        return redirect()->route('import.index')
            ->with('ok', "Impor selesai: {$baru} harga baru dan {$diperbarui} harga diperbarui.");
    }

    public function batal()
    {
        $draft = session('import_draft');
        if ($draft && ! empty($draft['path'])) {
            Storage::delete($draft['path']);
        }
        session()->forget('import_draft');

        return redirect()->route('import.create')->with('ok', 'Impor dibatalkan.');
    }

    // Membatalkan impor yang sudah tersimpan: menghapus harga yang masih dimiliki oleh impor itu.
    public function undo(Import $import)
    {
        $user = auth()->user();

        $hasil = DB::transaction(function () use ($import) {
            // Kunci baris impor agar klik ganda tidak memicu kondisi balapan
            $locked = Import::whereKey($import->id)->lockForUpdate()->firstOrFail();

            Gate::authorize('undo', $locked);

            if ($locked->status === 'dibatalkan') {
                return ['sudah_batal' => true, 'dihapus' => 0];
            }

            $jumlah = Price::where('import_id', $locked->id)->delete();
            $locked->update(['status' => 'dibatalkan']);

            // Bersihkan peringatan yatim (price_alerts) yang harganya sudah terhapus pada pasar & jenis terkait
            DB::table('price_alerts')
                ->where('jenis', $locked->jenis)
                ->where('market_id', $locked->market_id)
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('prices')
                        ->whereColumn('prices.tanggal', 'price_alerts.tanggal')
                        ->whereColumn('prices.commodity_id', 'price_alerts.commodity_id')
                        ->whereColumn('prices.jenis', 'price_alerts.jenis')
                        ->whereColumn('prices.market_id', 'price_alerts.market_id');
                })
                ->delete();

            return ['sudah_batal' => false, 'dihapus' => $jumlah];
        });

        if ($hasil['sudah_batal']) {
            return back()->with('ok', 'Impor ini sudah dibatalkan sebelumnya.');
        }

        ActivityLog::catat('batal_impor', "Batalkan impor #{$import->id} ({$import->nama_file}), {$hasil['dihapus']} harga dihapus.");

        // Sinkronkan ulang peringatan gejolak setelah pembatalan impor
        try {
            app(GejolakService::class)->deteksi('semua', $import->jenis, (int) $import->market_id);
        } catch (\Throwable $e) {
            Log::warning('Deteksi gejolak otomatis gagal setelah pembatalan impor: '.$e->getMessage());
        }

        if ($hasil['dihapus'] === 0) {
            return back()->with('ok', 'Impor dibatalkan. Impor ini tidak memiliki harga (sudah diperbarui oleh impor lain).');
        }

        return back()->with('ok', "Impor dibatalkan. {$hasil['dihapus']} harga dihapus.");
    }
}
