<?php

namespace App\Services;

use App\Models\Commodity;
use App\Models\CommodityAlias;
use App\Models\Price;
use App\Models\PriceAlert;
use App\Models\ReferencePrice;
use App\Models\StockRecord;
use App\Models\User;

class HarpaAssistantService
{
    public function __construct(private BmkgWeatherService $bmkg) {}

    /**
     * Jawab pertanyaan pengguna murni berdasarkan data lokal HARPA & peran pengguna.
     *
     * @return array{reply: string, links: array<int, array{label: string, url: string}>, suggestions: array<int, string>}
     */
    public function jawab(string $pertanyaan, User $user, string $sessionJenis): array
    {
        $teks = trim($pertanyaan);
        $low = mb_strtolower($teks);

        $allowedMarketIds = $user->role === 'enumerator' ? $user->allowedMarketIds() : null;
        $tanpaPasar = $user->role === 'enumerator' && empty($allowedMarketIds);
        if ($tanpaPasar) {
            return [
                'reply'       => 'Akun enumerator Anda belum ditugaskan ke pasar mana pun, sehingga belum ada data pasar yang dapat ditampilkan. Silakan hubungi Admin untuk menetapkan pasar.',
                'links'       => [['label' => 'Buka Profil', 'url' => route('profil.show')]],
                'suggestions' => ['Cara impor Excel?', 'Bagaimana prakiraan cuaca?'],
            ];
        }

        // Tentukan cakupan mode (produsen/konsumen) dan batas pasar enumerator
        $allowedJenis = $user->role === 'enumerator' ? $user->allowedJenis() : [];
        if ($user->role === 'enumerator' && count($allowedJenis) === 1) {
            $jenis = $allowedJenis[0];
        } elseif (str_contains($low, 'produsen') && ! str_contains($low, 'konsumen')) {
            $jenis = 'produsen';
        } elseif (str_contains($low, 'konsumen') && ! str_contains($low, 'produsen')) {
            $jenis = 'konsumen';
        } else {
            $jenis = in_array($sessionJenis, ['produsen', 'konsumen'], true) ? $sessionJenis : ($allowedJenis[0] ?? 'konsumen');
        }

        $saranDefault = [
            'Gejolak terbaru?',
            'Cek harga Telur',
            'Cuaca Singkawang hari ini?',
            'Ringkasan data',
        ];

        // 1. Cek pertanyaan tentang cuaca BMKG
        if ($this->cocokSalahSatu($low, ['cuaca', 'bmkg', 'hujan', 'petir', 'angin', 'suhu', 'panas', 'mendung'])) {
            return $this->jawabCuaca($saranDefault);
        }

        // 2. Cek pertanyaan tentang panduan / cara penggunaan
        if ($this->cocokSalahSatu($low, ['cara', 'panduan', 'tutorial', 'bantuan', 'help', 'impor', 'upload', 'excel', 'ekspor', 'unduh', 'pdf'])) {
            return $this->jawabPanduan($low, $user, $saranDefault);
        }

        // 3. Cek pertanyaan tentang stok akhir bulan
        if ($this->cocokSalahSatu($low, ['stok', 'persediaan', 'gudang'])) {
            return $this->jawabStok($saranDefault);
        }

        // 4. Cek pertanyaan tentang gejolak / peringatan / anomali
        if ($this->cocokSalahSatu($low, ['gejolak', 'peringatan', 'anomali', 'lonjakan', 'melonjak', 'waspada', 'zscore', 'z-score', 'iforest', 'isolation'])) {
            return $this->jawabGejolak($jenis, $allowedMarketIds, $saranDefault);
        }

        // 5. Cek apakah pengguna menyebut nama/alias komoditas (atau menanyakan harga)
        $komoditasCocok = $this->cariKomoditas($low, $jenis);
        if ($komoditasCocok || $this->cocokSalahSatu($low, ['harga', 'berapa', 'het', 'hap', 'acuan', 'termahal', 'termurah'])) {
            return $this->jawabHarga($komoditasCocok, $jenis, $allowedMarketIds, $saranDefault);
        }

        // 6. Cek pertanyaan ringkasan / statistik / sapaan
        if ($this->cocokSalahSatu($low, ['ringkas', 'ringkasan', 'statistik', 'total', 'jumlah', 'data', 'halo', 'hai', 'pagi', 'siang', 'sore', 'malam', 'apa itu harpa'])) {
            return $this->jawabRingkasan($jenis, $allowedMarketIds, $saranDefault);
        }

        return [
            'reply' => "Saya Asisten Data HARPA (berbasis database lokal, mode {$jenis}). Saya bisa membantu menjawab seputar:\n"
                ."• Peringatan gejolak harga terbaru\n"
                ."• Harga komoditas terbaru & perbandingan HET/HAP\n"
                ."• Prakiraan cuaca BMKG Kota Singkawang\n"
                ."• Ringkasan data, stok akhir bulan, & panduan fitur",
            'links'       => [
                ['label' => 'Buka Grafik Harga', 'url' => route('grafik.index')],
                ['label' => 'Lihat Peringatan', 'url' => route('peringatan.index')],
            ],
            'suggestions' => $saranDefault,
        ];
    }

    private function jawabGejolak(string $jenis, ?array $allowedMarketIds, array $saranDefault): array
    {
        $alerts = PriceAlert::with(['commodity', 'market'])
            ->where('jenis', $jenis)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('market_id', $allowedMarketIds))
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        if ($alerts->isEmpty()) {
            return [
                'reply'       => 'Belum ada peringatan gejolak yang tercatat untuk mode '.ucfirst($jenis).' saat ini.',
                'links'       => [['label' => 'Buka Halaman Peringatan', 'url' => route('peringatan.index')]],
                'suggestions' => $saranDefault,
            ];
        }

        $baris = [];
        foreach ($alerts as $a) {
            $metode = match ($a->metode) {
                'persen' => 'Persen ('.($a->nilai > 0 ? '+' : '').number_format((float) $a->nilai, 1, ',', '.').'%)',
                'zscore' => 'Z-Score ('.number_format((float) $a->nilai, 2, ',', '.').')',
                default  => 'Isolation Forest',
            };
            $baris[] = sprintf(
                '• %s — %s (%s): %s [%s]',
                $a->tanggal->format('d-m-Y'),
                $a->commodity?->nama ?? '-',
                $a->market?->nama ?? '-',
                $metode,
                ucfirst($a->tingkat)
            );
        }

        return [
            'reply' => 'Berikut '.count($baris).' peringatan gejolak terbaru (Mode '.ucfirst($jenis)."):\n".implode("\n", $baris),
            'links' => [
                ['label' => 'Lihat Semua Peringatan', 'url' => route('peringatan.index')],
                ['label' => 'Perbandingan Metode', 'url' => route('perbandingan.index')],
            ],
            'suggestions' => $saranDefault,
        ];
    }

    private function jawabHarga(?Commodity $komoditas, string $jenis, ?array $allowedMarketIds, array $saranDefault): array
    {
        if (! $komoditas) {
            $terbaru = Price::with(['commodity', 'market'])
                ->where('jenis', $jenis)
                ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('market_id', $allowedMarketIds))
                ->orderBy('tanggal', 'desc')
                ->orderBy('id', 'desc')
                ->limit(5)
                ->get();

            if ($terbaru->isEmpty()) {
                return [
                    'reply'       => 'Belum ada data harga tersimpan untuk mode '.ucfirst($jenis).'.',
                    'links'       => [['label' => 'Buka Arsip Harga', 'url' => route('arsip.index')]],
                    'suggestions' => $saranDefault,
                ];
            }

            $baris = $terbaru->map(fn (Price $p) => sprintf(
                '• %s (%s, %s): Rp%s/%s',
                $p->commodity?->nama ?? '-',
                $p->market?->nama ?? '-',
                $p->tanggal->format('d-m-Y'),
                number_format((float) $p->harga, 0, ',', '.'),
                $p->commodity?->satuan ?? 'kg'
            ))->all();

            return [
                'reply' => 'Sebutkan nama komoditas spesifik (mis. "harga telur" atau "harga beras"). Berikut 5 catatan harga terbaru (Mode '.ucfirst($jenis)."):\n".implode("\n", $baris),
                'links' => [['label' => 'Cari di Arsip Harga', 'url' => route('arsip.index')]],
                'suggestions' => ['Harga Telur Ayam Ras', 'Harga Beras Premium', 'Gejolak terbaru?'],
            ];
        }

        $hargaRows = Price::with('market')
            ->where('jenis', $jenis)
            ->where('commodity_id', $komoditas->id)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('market_id', $allowedMarketIds))
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->unique('market_id');

        if ($hargaRows->isEmpty()) {
            return [
                'reply'       => "Belum ada catatan harga untuk {$komoditas->nama} pada mode ".ucfirst($jenis).'.',
                'links'       => [['label' => 'Buka Grafik Harga', 'url' => route('grafik.index')]],
                'suggestions' => $saranDefault,
            ];
        }

        $acuan = ReferencePrice::where('commodity_id', $komoditas->id)
            ->where('jenis', $jenis)
            ->orderBy('berlaku_mulai', 'desc')
            ->first();

        $baris = [];
        foreach ($hargaRows as $p) {
            $infoAcuan = '';
            if ($acuan && $acuan->harga > 0) {
                $selisih = (float) $p->harga - (float) $acuan->harga;
                $infoAcuan = $selisih > 0
                    ? ' (di atas acuan Rp'.number_format((float) $acuan->harga, 0, ',', '.').')'
                    : ' (sesuai/di bawah acuan Rp'.number_format((float) $acuan->harga, 0, ',', '.').')';
            }

            $baris[] = sprintf(
                '• %s (%s): Rp%s/%s%s',
                $p->market?->nama ?? '-',
                $p->tanggal->format('d-m-Y'),
                number_format((float) $p->harga, 0, ',', '.'),
                $komoditas->satuan,
                $infoAcuan
            );
        }

        return [
            'reply' => "Harga terbaru {$komoditas->nama} (Mode ".ucfirst($jenis)."):\n".implode("\n", $baris),
            'links' => [
                ['label' => 'Lihat Grafik '.$komoditas->nama, 'url' => route('grafik.index', ['commodity_id' => $komoditas->id])],
                ['label' => 'Buka Arsip Data', 'url' => route('arsip.index', ['commodity_id' => $komoditas->id])],
            ],
            'suggestions' => $saranDefault,
        ];
    }

    private function jawabCuaca(array $saranDefault): array
    {
        $cuaca = $this->bmkg->ambilPrakiraan();
        if (! $cuaca) {
            return [
                'reply'       => 'Data prakiraan cuaca BMKG Kota Singkawang belum tersedia saat ini (membutuhkan koneksi internet untuk pembaruan pertama).',
                'links'       => [['label' => 'Lihat Dashboard', 'url' => route('dashboard')]],
                'suggestions' => $saranDefault,
            ];
        }

        $now = $cuaca['saat_ini'];
        $dampak = $cuaca['dampak'];

        return [
            'reply' => "Prakiraan Cuaca BMKG {$cuaca['lokasi']} ({$cuaca['sub_lokasi']}):\n"
                ."• Saat ini ({$now['jam']}): {$now['deskripsi']}, {$now['suhu']}°C, kelembapan {$now['kelembapan']}%, angin {$now['angin']} km/jam.\n"
                ."• Dampak Ketahanan Pangan: {$dampak['label']} — {$dampak['pesan']}",
            'links'       => [['label' => 'Lihat di Dashboard', 'url' => route('dashboard')]],
            'suggestions' => $saranDefault,
        ];
    }

    private function jawabRingkasan(string $jenis, ?array $allowedMarketIds, array $saranDefault): array
    {
        $base = Price::where('jenis', $jenis)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('market_id', $allowedMarketIds));

        $totalHarga = (clone $base)->count();
        $totalKomoditas = (clone $base)->distinct('commodity_id')->count('commodity_id');
        $batas = (clone $base)->selectRaw('MIN(tanggal) as awal, MAX(tanggal) as akhir')->first();

        $totalAlert = PriceAlert::where('jenis', $jenis)
            ->when($allowedMarketIds !== null, fn ($q) => $q->whereIn('market_id', $allowedMarketIds))
            ->count();

        $rentang = ($batas && $batas->awal && $batas->akhir)
            ? substr((string) $batas->awal, 0, 10).' s.d. '.substr((string) $batas->akhir, 0, 10)
            : 'Belum ada data';

        return [
            'reply' => 'Ringkasan data HARPA (Mode '.ucfirst($jenis)."):\n"
                .'• Total catatan harga: '.number_format($totalHarga, 0, ',', '.')." baris\n"
                ."• Komoditas terisi: {$totalKomoditas} komoditas\n"
                ."• Rentang tanggal: {$rentang}\n"
                ."• Total peringatan gejolak: {$totalAlert} catatan",
            'links' => [
                ['label' => 'Buka Laporan Bulanan', 'url' => route('laporan.bulanan')],
                ['label' => 'Unduh Excel Arsip', 'url' => route('arsip.index')],
            ],
            'suggestions' => $saranDefault,
        ];
    }

    private function jawabStok(array $saranDefault): array
    {
        $rows = StockRecord::with('commodity')
            ->orderBy('bulan', 'desc')
            ->orderBy('commodity_id')
            ->limit(5)
            ->get();

        if ($rows->isEmpty()) {
            return [
                'reply'       => 'Belum ada catatan stok akhir bulan yang tersimpan.',
                'links'       => [['label' => 'Buka Menu Stok', 'url' => route('stok.index')]],
                'suggestions' => $saranDefault,
            ];
        }

        $baris = $rows->map(fn (StockRecord $s) => sprintf(
            '• %s — %s: %s %s',
            $s->bulan,
            $s->commodity?->nama ?? '-',
            number_format((float) $s->jumlah, 1, ',', '.'),
            $s->satuan ?: ($s->commodity?->satuan ?? '')
        ))->all();

        return [
            'reply'       => "Catatan stok akhir bulan terbaru:\n".implode("\n", $baris),
            'links'       => [['label' => 'Lihat Semua Stok', 'url' => route('stok.index')]],
            'suggestions' => $saranDefault,
        ];
    }

    private function jawabPanduan(string $low, User $user, array $saranDefault): array
    {
        if (str_contains($low, 'impor') || str_contains($low, 'upload') || str_contains($low, 'excel')) {
            $bolehImpor = in_array($user->role, ['admin', 'enumerator'], true);
            $teks = "Langkah Impor Data Excel di HARPA:\n"
                ."1. Buka menu Data → Impor Data.\n"
                ."2. Pilih Pasar dan unggah berkas Excel (.xlsx/.xls).\n"
                ."3. Periksa ringkasan pada halaman Pratinjau (lembar valid, duplikat, atau baris dilewati).\n"
                .'4. Klik Simpan Impor — data langsung masuk ke database & grafik.';

            return [
                'reply'       => $teks,
                'links'       => $bolehImpor ? [['label' => 'Buka Impor Data', 'url' => route('import.create')]] : [],
                'suggestions' => $saranDefault,
            ];
        }

        if (str_contains($low, 'ekspor') || str_contains($low, 'unduh') || str_contains($low, 'laporan') || str_contains($low, 'pdf')) {
            return [
                'reply' => "Untuk mengambil data/laporan dari HARPA:\n"
                    ."• Rekap bulanan & PDF: buka Analisis → Laporan Bulanan lalu klik Unduh Excel atau Cetak / Simpan PDF.\n"
                    .'• Data mentah harian: buka Data → Arsip Data Harga, atur filter, lalu klik Unduh Excel Data Mentah.',
                'links' => [
                    ['label' => 'Buka Laporan Bulanan', 'url' => route('laporan.bulanan')],
                    ['label' => 'Buka Arsip Harga', 'url' => route('arsip.index')],
                ],
                'suggestions' => $saranDefault,
            ];
        }

        return [
            'reply' => "Panduan cepat HARPA:\n"
                ."• Mengisi harga: gunakan Impor Data (Excel) atau Input Harga Manual.\n"
                ."• Memantau tren & gejolak: buka Grafik Harga, Banding Bulanan, dan Peringatan.\n"
                .'• Mengambil rekap: buka Laporan Bulanan atau Arsip Data Harga.',
            'links'       => [['label' => 'Buka Dashboard', 'url' => route('dashboard')]],
            'suggestions' => $saranDefault,
        ];
    }

    private function cariKomoditas(string $low, string $jenis): ?Commodity
    {
        $komoditasList = Commodity::aktif()->untukJenis($jenis)->get();

        // Urutkan dari nama terpanjang agar "Cabai Merah Keriting" menang sebelum "Cabai"
        $sorted = $komoditasList->sortByDesc(fn (Commodity $c) => mb_strlen($c->nama));
        foreach ($sorted as $c) {
            if (str_contains($low, mb_strtolower($c->nama))) {
                return $c;
            }
        }

        // Cek kata kunci parsial (minimal 4 huruf) pada nama komoditas
        $kataTanya = preg_split('/\s+/', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $low)) ?: [];
        $kataAbaikan = ['harga', 'berapa', 'terbaru', 'hari', 'bulan', 'kemarin', 'pasar', 'produsen', 'konsumen', 'yang', 'untuk', 'data', 'cek'];
        foreach ($kataTanya as $kt) {
            if (mb_strlen($kt) < 4 || in_array($kt, $kataAbaikan, true)) {
                continue;
            }
            foreach ($sorted as $c) {
                if (str_contains(mb_strtolower($c->nama), $kt)) {
                    return $c;
                }
            }
        }

        // Cek tabel alias komoditas
        $aliases = CommodityAlias::with('commodity')->get();
        foreach ($aliases as $al) {
            if ($al->commodity && $al->commodity->aktif && str_contains($low, mb_strtolower($al->alias))) {
                return $al->commodity;
            }
        }

        return null;
    }

    private function cocokSalahSatu(string $teks, array $kataKunci): bool
    {
        foreach ($kataKunci as $k) {
            if (str_contains($teks, $k)) {
                return true;
            }
        }

        return false;
    }
}
