<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\PriceAlert;
use Illuminate\Support\Facades\DB;

class GejolakService
{
    public function __construct(private readonly PriceSeriesService $series)
    {
    }

    /**
     * Jalankan deteksi gejolak harga (persen dan/atau zscore) lalu sinkronkan ke tabel price_alerts.
     * Sinkronisasi memakai upsert + hapus hanya baris usang agar ID peringatan aktif (dan relasi alasan) tetap utuh.
     *
     * @return array<string, int> Jumlah peringatan per metode
     */
    public function deteksi(string $metode = 'semua', ?string $jenis = null, ?int $marketId = null): array
    {
        $daftarMetode = match ($metode) {
            'persen' => ['persen'],
            'zscore' => ['zscore'],
            default  => ['persen', 'zscore'],
        };

        $jedaMaks  = (int) config('harpa.jeda_maks_hari', 3);
        $jendela   = (int) AppSetting::getValue('zscore_jendela', config('harpa.zscore_jendela', 7));
        $minTitik  = (int) config('harpa.zscore_min_titik', 5);

        $komoditasMap = Commodity::aktif()
            ->where('dipantau', true)
            ->with('threshold')
            ->get()
            ->keyBy('id');

        $pasarIds = Market::aktif()
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
            ->when($marketId, fn ($q) => $q->where('id', $marketId))
            ->pluck('id')
            ->all();

        $hasil = [];
        foreach ($daftarMetode as $m) {
            $hasil[$m] = [];
        }

        if ($komoditasMap->isNotEmpty() && ! empty($pasarIds)) {
            $prices = Price::whereIn('commodity_id', $komoditasMap->keys()->all())
                ->whereIn('market_id', $pasarIds)
                ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
                ->orderBy('tanggal')
                ->get(['tanggal', 'commodity_id', 'market_id', 'jenis', 'harga']);

            foreach ($prices->groupBy(fn ($p) => $p->jenis.'|'.$p->market_id.'|'.$p->commodity_id) as $items) {
                $contoh    = $items->first();
                $komoditas = $komoditasMap->get($contoh->commodity_id);
                if (! $komoditas) {
                    continue;
                }

                $daftar = $items->values();

                if (in_array('persen', $daftarMetode, true)) {
                    $ambang = $this->series->ambangKomoditas($komoditas);
                    if ($ambang !== null && $ambang > 0) {
                        $this->deteksiPersen($daftar, $ambang, $jedaMaks, $hasil['persen']);
                    }
                }

                if (in_array('zscore', $daftarMetode, true)) {
                    $this->deteksiZScore($daftar, $jendela, $minTitik, $hasil['zscore']);
                }
            }
        }

        // Simpan secara idempoten dalam satu transaksi DB
        $ringkasan = [];
        DB::transaction(function () use ($daftarMetode, $hasil, $jenis, $marketId, &$ringkasan) {
            $now = now();

            foreach ($daftarMetode as $m) {
                $baris = $hasil[$m];
                $ringkasan[$m] = count($baris);

                $kunciBaru = [];
                $payload = [];
                foreach ($baris as $b) {
                    $k = $b['tanggal'].'|'.$b['commodity_id'].'|'.$b['market_id'].'|'.$b['jenis'];
                    $kunciBaru[$k] = true;
                    $payload[] = $b + [
                        'metode'     => $m,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                // Upsert agar baris peringatan yang masih aktif tidak kehilangan ID (melindungi alert_reasons)
                foreach (array_chunk($payload, 500) as $bagian) {
                    PriceAlert::upsert(
                        $bagian,
                        ['tanggal', 'commodity_id', 'market_id', 'jenis', 'metode'],
                        ['nilai', 'tingkat', 'updated_at']
                    );
                }

                // Hapus hanya peringatan lama untuk metode & cakupan ini yang sudah tidak lagi memicu
                $lama = PriceAlert::where('metode', $m)
                    ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
                    ->when($marketId, fn ($q) => $q->where('market_id', $marketId))
                    ->get(['id', 'tanggal', 'commodity_id', 'market_id', 'jenis']);

                $hapusIds = [];
                foreach ($lama as $l) {
                    $k = $l->tanggal->format('Y-m-d').'|'.$l->commodity_id.'|'.$l->market_id.'|'.$l->jenis;
                    if (! isset($kunciBaru[$k])) {
                        $hapusIds[] = $l->id;
                    }
                }

                if (! empty($hapusIds)) {
                    PriceAlert::whereIn('id', $hapusIds)->delete();
                }
            }
        });

        return $ringkasan;
    }

    private function deteksiPersen($daftar, float $ambang, int $jedaMaks, array &$output): void
    {
        $prevHarga = null;
        $prevTgl   = null;

        foreach ($daftar as $p) {
            $harga = (float) $p->harga;
            $tgl   = $p->tanggal;

            if ($prevHarga !== null && $prevHarga > 0 && $prevTgl !== null) {
                $selisihHari = (int) $prevTgl->diffInDays($tgl);

                if ($selisihHari <= $jedaMaks) {
                    $pct = round(($harga - $prevHarga) / $prevHarga * 100, 4);

                    if (abs($pct) >= $ambang) {
                        // Tingkat tinggi bila |pct| >= 2x ambang, atau >= 25% pada mode konsumen (acuan Perwali 36/2024)
                        $tinggi = abs($pct) >= ($ambang * 2) || ($p->jenis === 'konsumen' && abs($pct) >= 25);

                        $output[] = [
                            'tanggal'      => $tgl->format('Y-m-d'),
                            'commodity_id' => $p->commodity_id,
                            'market_id'    => $p->market_id,
                            'jenis'        => $p->jenis,
                            'nilai'        => $pct,
                            'tingkat'      => $tinggi ? 'tinggi' : 'sedang',
                        ];
                    }
                }
            }

            $prevHarga = $harga;
            $prevTgl   = $tgl;
        }
    }

    private function deteksiZScore($daftar, int $jendela, int $minTitik, array &$output): void
    {
        $riwayat = []; // harga pada titik-titik sebelum hari ini

        foreach ($daftar as $p) {
            $harga = (float) $p->harga;

            if (count($riwayat) >= $minTitik) {
                $slice = array_slice($riwayat, -$jendela);
                $n     = count($slice);
                $mean  = array_sum($slice) / $n;

                $varians = 0.0;
                foreach ($slice as $x) {
                    $varians += ($x - $mean) ** 2;
                }
                $std = sqrt($varians / $n);

                // Jika simpangan baku = 0 (harga konstan), lewati agar tidak terjadi pembagian nol
                if ($std > 0) {
                    $z = ($harga - $mean) / $std;
                    $absZ = abs($z);

                    if ($absZ >= 2.0) {
                        $output[] = [
                            'tanggal'      => $p->tanggal->format('Y-m-d'),
                            'commodity_id' => $p->commodity_id,
                            'market_id'    => $p->market_id,
                            'jenis'        => $p->jenis,
                            'nilai'        => round($z, 4),
                            'tingkat'      => $absZ >= 3.0 ? 'tinggi' : 'sedang',
                        ];
                    }
                }
            }

            $riwayat[] = $harga;
        }
    }
}
