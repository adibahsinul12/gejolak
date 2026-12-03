<?php

namespace App\Console\Commands;

use App\Models\PriceAlert;
use App\Support\InputSanitizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImporIforest extends Command
{
    protected $signature = 'harpa:impor-iforest {berkas : Path CSV hasil keluaran python/iforest.py}';

    protected $description = 'Mengimpor hasil deteksi anomali Isolation Forest (label = -1) ke tabel price_alerts';

    public function handle(): int
    {
        $berkas = (string) $this->argument('berkas');
        $path = (str_starts_with($berkas, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $berkas))
            ? $berkas
            : base_path($berkas);

        if (! is_file($path) || ! is_readable($path)) {
            $this->error("Berkas hasil Isolation Forest tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $fp = fopen($path, 'r');
        if ($fp === false) {
            $this->error("Gagal membuka berkas: {$path}");

            return self::FAILURE;
        }

        $header = fgetcsv($fp);
        if (! is_array($header)) {
            fclose($fp);
            $this->error('Berkas CSV kosong atau tidak memiliki header.');

            return self::FAILURE;
        }

        $indeks = array_flip(array_map('trim', $header));
        foreach (['tanggal', 'commodity_id', 'market_id', 'jenis', 'skor', 'label'] as $wajib) {
            if (! isset($indeks[$wajib])) {
                fclose($fp);
                $this->error("Kolom wajib '{$wajib}' tidak ditemukan di CSV.");

                return self::FAILURE;
            }
        }

        $anomali = [];
        while (($row = fgetcsv($fp)) !== false) {
            if (count($row) < 6) {
                continue;
            }
            $label = (int) trim((string) $row[$indeks['label']]);
            if ($label !== -1) {
                continue;
            }

            $tanggal     = InputSanitizer::tanggal((string) $row[$indeks['tanggal']]);
            $commodityId = (int) $row[$indeks['commodity_id']];
            $marketId    = (int) $row[$indeks['market_id']];
            $jenis       = trim((string) $row[$indeks['jenis']]);
            $skorRaw     = trim((string) $row[$indeks['skor']]);

            if (
                $tanggal === null
                || $commodityId <= 0
                || $marketId <= 0
                || ! in_array($jenis, ['produsen', 'konsumen'], true)
                || ! is_numeric($skorRaw)
                || ! is_finite((float) $skorRaw)
            ) {
                continue;
            }

            $anomali[] = [
                'tanggal'      => $tanggal,
                'commodity_id' => $commodityId,
                'market_id'    => $marketId,
                'jenis'        => $jenis,
                'nilai'        => round((float) $skorRaw, 4),
            ];
        }
        fclose($fp);

        // Tentukan ambang 1% skor terburuk (paling kecil/negatif) sebagai tingkat 'tinggi'
        $batasSkorTinggi = null;
        if (count($anomali) > 0) {
            $skorUrut = array_column($anomali, 'nilai');
            sort($skorUrut); // paling negatif di indeks 0
            $idxTinggi = max(0, (int) ceil(count($skorUrut) * 0.01) - 1);
            $batasSkorTinggi = $skorUrut[$idxTinggi];
        }

        DB::transaction(function () use ($anomali, $batasSkorTinggi) {
            $now = now();
            $kunciBaru = [];
            $payload = [];

            foreach ($anomali as $a) {
                $k = $a['tanggal'].'|'.$a['commodity_id'].'|'.$a['market_id'].'|'.$a['jenis'];
                $kunciBaru[$k] = true;

                $tingkat = ($batasSkorTinggi !== null && $a['nilai'] <= $batasSkorTinggi) ? 'tinggi' : 'sedang';

                $payload[] = $a + [
                    'metode'     => 'isolation_forest',
                    'tingkat'    => $tingkat,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Upsert agar alert_reasons pada peringatan IF yang masih aktif tidak hilang
            foreach (array_chunk($payload, 500) as $bagian) {
                PriceAlert::upsert(
                    $bagian,
                    ['tanggal', 'commodity_id', 'market_id', 'jenis', 'metode'],
                    ['nilai', 'tingkat', 'updated_at']
                );
            }

            // Hapus hanya anomali IF lama yang tidak lagi muncul
            $lama = PriceAlert::where('metode', 'isolation_forest')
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
        });

        $this->info('Impor Isolation Forest selesai: '.count($anomali).' anomali tersimpan ke price_alerts.');

        return self::SUCCESS;
    }
}
