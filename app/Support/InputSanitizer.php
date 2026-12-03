<?php

namespace App\Support;

class InputSanitizer
{
    /**
     * Validasi ketat parameter tanggal format YYYY-MM-DD (termasuk validitas kalender).
     */
    public static function tanggal(mixed $nilai): ?string
    {
        if (! is_string($nilai)) {
            return null;
        }

        $bersih = trim($nilai);
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $bersih, $m)) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $bersih : null;
    }

    /**
     * Validasi ketat parameter bulan format YYYY-MM (bulan 01-12).
     */
    public static function bulan(mixed $nilai): ?string
    {
        if (! is_string($nilai)) {
            return null;
        }

        $bersih = trim($nilai);
        if (! preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $bersih)) {
            return null;
        }

        return $bersih;
    }

    /**
     * Escape karakter wildcard LIKE (%, _, \) agar pencarian tidak bisa dimanipulasi.
     */
    public static function escapeLike(string $kata, int $maksPanjang = 100): string
    {
        $potong = mb_substr(trim($kata), 0, $maksPanjang);

        return addcslashes($potong, '\\%_');
    }

    /**
     * Cegah Formula Injection pada ekspor Excel/CSV jika teks diawali =, +, -, @, tab, atau CR.
     */
    public static function selExcel(string $teks): string
    {
        return preg_match('/^[\s]*[=+\-@\t\r]/', $teks) ? "'".$teks : $teks;
    }
}
