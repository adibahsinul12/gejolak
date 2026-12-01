<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel audit perubahan/penghapusan harga (diisi otomatis oleh Trigger MySQL)
        Schema::create('price_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('price_id');
            $table->string('aksi', 15); // UPDATE | DELETE
            $table->date('tanggal');
            $table->unsignedBigInteger('commodity_id');
            $table->unsignedBigInteger('market_id');
            $table->string('jenis', 20);
            $table->decimal('harga_lama', 12, 2)->nullable();
            $table->decimal('harga_baru', 12, 2)->nullable();
            $table->string('sumber_lama', 20)->nullable();
            $table->string('sumber_baru', 20)->nullable();
            $table->timestamp('dicatat_pada')->useCurrent();

            $table->index(['aksi', 'dicatat_pada'], 'price_audit_aksi_waktu');
        });

        // View, Trigger, dan Stored Procedure khusus driver MySQL/MariaDB (SQLite di PHPUnit memakai fallback Eloquent)
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // 1. Database View: menggabungkan prices + commodities + markets
        DB::unprepared('DROP VIEW IF EXISTS v_harga_lengkap');
        DB::unprepared("
            CREATE VIEW v_harga_lengkap AS
            SELECT
                p.id,
                p.tanggal,
                p.jenis,
                p.harga,
                p.sumber,
                p.import_id,
                c.id AS commodity_id,
                c.nama AS nama_komoditas,
                c.satuan,
                c.kelompok,
                c.dipantau,
                m.id AS market_id,
                m.nama AS nama_pasar
            FROM prices p
            INNER JOIN commodities c ON c.id = p.commodity_id
            INNER JOIN markets m ON m.id = p.market_id
        ");

        // 2. Trigger AFTER UPDATE pada tabel prices (mencatat jejak perubahan harga/sumber)
        DB::unprepared('DROP TRIGGER IF EXISTS trg_prices_after_update');
        DB::unprepared("
            CREATE TRIGGER trg_prices_after_update
            AFTER UPDATE ON prices
            FOR EACH ROW
            BEGIN
                IF OLD.harga <> NEW.harga OR OLD.sumber <> NEW.sumber THEN
                    INSERT INTO price_audit_logs (
                        price_id, aksi, tanggal, commodity_id, market_id, jenis,
                        harga_lama, harga_baru, sumber_lama, sumber_baru, dicatat_pada
                    ) VALUES (
                        OLD.id, 'UPDATE', NEW.tanggal, NEW.commodity_id, NEW.market_id, NEW.jenis,
                        OLD.harga, NEW.harga, OLD.sumber, NEW.sumber, NOW()
                    );
                END IF;
            END
        ");

        // 3. Trigger AFTER DELETE pada tabel prices (mencatat jejak penghapusan harga, mis. pembatalan impor)
        DB::unprepared('DROP TRIGGER IF EXISTS trg_prices_after_delete');
        DB::unprepared("
            CREATE TRIGGER trg_prices_after_delete
            AFTER DELETE ON prices
            FOR EACH ROW
            BEGIN
                INSERT INTO price_audit_logs (
                    price_id, aksi, tanggal, commodity_id, market_id, jenis,
                    harga_lama, harga_baru, sumber_lama, sumber_baru, dicatat_pada
                ) VALUES (
                    OLD.id, 'DELETE', OLD.tanggal, OLD.commodity_id, OLD.market_id, OLD.jenis,
                    OLD.harga, NULL, OLD.sumber, NULL, NOW()
                );
            END
        ");

        // 4. Stored Procedure: Rekap bulanan per komoditas untuk 1 pasar (dipakai Laporan Bulanan & Banding Bulanan)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rekap_bulanan_pasar');
        DB::unprepared("
            CREATE PROCEDURE sp_rekap_bulanan_pasar(
                IN p_jenis VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_market_id BIGINT UNSIGNED,
                IN p_awal DATE,
                IN p_akhir DATE
            )
            BEGIN
                SELECT
                    commodity_id,
                    AVG(harga) AS rata,
                    MAX(harga) AS maks,
                    MIN(harga) AS min,
                    COUNT(DISTINCT tanggal) AS hari
                FROM prices
                WHERE jenis = p_jenis
                  AND market_id = p_market_id
                  AND tanggal >= p_awal
                  AND tanggal <= p_akhir
                GROUP BY commodity_id;
            END
        ");

        // 5. Stored Procedure: Ringkasan 4 kartu Dashboard dalam 1 panggilan (p_market_id = 0 untuk semua pasar)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_ringkasan_dashboard');
        DB::unprepared("
            CREATE PROCEDURE sp_ringkasan_dashboard(
                IN p_jenis VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_market_id BIGINT UNSIGNED
            )
            BEGIN
                SELECT
                    COUNT(*) AS jumlah_harga,
                    COUNT(DISTINCT commodity_id) AS jumlah_komoditas,
                    MIN(tanggal) AS awal,
                    MAX(tanggal) AS akhir,
                    (
                        SELECT COUNT(*)
                        FROM imports
                        WHERE jenis = p_jenis
                          AND status = 'selesai'
                          AND (p_market_id = 0 OR market_id = p_market_id)
                    ) AS jumlah_impor
                FROM prices
                WHERE jenis = p_jenis
                  AND (p_market_id = 0 OR market_id = p_market_id);
            END
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_ringkasan_dashboard');
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_rekap_bulanan_pasar');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_prices_after_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_prices_after_update');
            DB::unprepared('DROP VIEW IF EXISTS v_harga_lengkap');
        }

        Schema::dropIfExists('price_audit_logs');
    }
};
