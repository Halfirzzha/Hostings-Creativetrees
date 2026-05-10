<?php

namespace App\Support;

/**
 * Konversi dan tampilan satuan penyimpanan berbasis MB.
 *
 * Basis penyimpanan: MB (megabyte)
 * 1 GB = 1.000 MB
 * 1 TB = 1.000.000 MB
 * 1 KB = 0,001 MB
 *
 * Alur input : "1.5 GB" → parseToMb → 1500 (disimpan ke DB)
 * Alur output: 1500 (dari DB) → formatFromMb → "1.5 GB" (ditampilkan)
 */
class StorageUnit
{
    private const KB_TO_MB = 0.001;
    private const GB_TO_MB = 1_000;
    private const TB_TO_MB = 1_000_000;

    /**
     * Parse berbagai format input menjadi nilai MB (integer).
     *
     * Contoh input yang diterima:
     *   "500"       → 500 MB
     *   "1.5 GB"    → 1500 MB
     *   "2 TB"      → 2.000.000 MB
     *   "900 MB"    → 900 MB
     *   "500 KB"    → 1 MB (dibulatkan)
     *   "1,500 GB"  → 1500 GB = 1.500.000 MB (koma = pemisah ribuan)
     */
    public static function parseToMb(string|int|float|null $input): ?int
    {
        if ($input === null) {
            return null;
        }

        $raw = trim((string) $input);

        if ($raw === '') {
            return null;
        }

        // Sudah angka murni → anggap MB
        if (is_numeric($raw)) {
            return max(0, (int) round((float) $raw));
        }

        // Ambil angka + unit dari string seperti "1.5 GB", "900 MB", "2 TB"
        if (! preg_match('/^([\d\s,._]+)\s*([A-Za-z]*)\s*$/u', $raw, $matches)) {
            // Fallback: ambil digit saja, anggap MB
            $digits = preg_replace('/\D/', '', $raw);

            return $digits !== '' ? max(0, (int) $digits) : null;
        }

        // Normalisasi bagian angka:
        // Koma dianggap pemisah ribuan → dihapus ("1,500" → "1500")
        // Titik dianggap pemisah desimal ("1.5" → 1.5)
        $numStr = str_replace([' ', '_', ','], ['', '', ''], $matches[1]);
        $number = (float) $numStr;
        $unit   = strtoupper(trim($matches[2]));

        $mb = match ($unit) {
            'KB'     => $number * self::KB_TO_MB,
            '', 'MB' => $number,
            'GB'     => $number * self::GB_TO_MB,
            'TB'     => $number * self::TB_TO_MB,
            default  => $number,
        };

        return max(0, (int) round($mb));
    }

    /**
     * Format nilai MB dari DB ke tampilan yang human-friendly.
     *
     * Aturan:
     *   >= 1.000.000 MB → tampil TB
     *   >= 1.000 MB     → tampil GB
     *   lainnya         → tampil MB
     *
     * Contoh:
     *   82829   → "82.83 GB"
     *   1500    → "1.5 GB"
     *   250     → "250 MB"
     *   2400000 → "2.4 TB"
     *   1250000 → "1.25 TB"
     */
    public static function formatFromMb(int|float|null $mb): string
    {
        if ($mb === null || $mb < 0) {
            return '—';
        }

        $mb = (float) $mb;

        if ($mb === 0.0) {
            return '0 MB';
        }

        if ($mb >= self::TB_TO_MB) {
            return self::formatNumber($mb / self::TB_TO_MB) . ' TB';
        }

        if ($mb >= self::GB_TO_MB) {
            return self::formatNumber($mb / self::GB_TO_MB) . ' GB';
        }

        return self::formatNumber($mb) . ' MB';
    }

    /**
     * Format angka dengan aturan:
     * - Bilangan bulat    : pemisah ribuan titik (1.250)
     * - Bilangan desimal  : desimal titik, maks 2 digit, tanpa trailing zero (82.83, 1.5, 2.4)
     */
    public static function formatNumber(float $value): string
    {
        $rounded = round($value, 2);
        $int     = (int) round($rounded);

        // Cek apakah efektif bilangan bulat (toleransi floating-point)
        if (abs($rounded - $int) < 0.005) {
            return number_format($int, 0, ',', '.');
        }

        // Desimal: gunakan titik sebagai pemisah desimal, tanpa pemisah ribuan
        $formatted = number_format($rounded, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }

    /**
     * Format nilai MB untuk label singkat di form (helper text).
     * Contoh: parseToMb lalu formatFromMb untuk preview real-time.
     */
    public static function previewInput(string|null $input): string
    {
        $mb = self::parseToMb($input);

        if ($mb === null) {
            return '—';
        }

        return self::formatFromMb($mb) . " ({$mb} MB)";
    }
}
