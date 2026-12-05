<?php

namespace App\Support;

/**
 * Aritmetika kuantitas presisi 4 desimal tanpa float (Bagian 2 aturan 1).
 * Presisi internal 10 digit; pembulatan hanya di output (SCALE = 4).
 */
final class Decimal
{
    public const SCALE = 4;
    private const INTERNAL = 10;

    /**
     * Normalisasi ke string numerik. TIDAK membulatkan.
     * Float dikonversi dengan sprintf presisi tinggi untuk menghindari notasi ilmiah.
     */
    public static function of(int|float|string|null $v): string
    {
        if ($v === null || $v === '') return '0';
        if (is_int($v)) return (string) $v;
        if (is_float($v)) {
            $v = sprintf('%.10F', $v);
            $v = rtrim(rtrim($v, '0'), '.');
            if ($v === '' || $v === '-') $v = '0';
        }
        $v = trim((string) $v);
        if (!preg_match('/^-?\d+(\.\d+)?$/', $v)) return '0';
        return $v;
    }

    /** Pembulatan half-away-from-zero pada SCALE (hanya dipanggil di output). */
    private static function round(string $v): string
    {
        $negative = str_starts_with($v, '-');
        $abs = ltrim($v, '-');

        // Tambahkan half-unit di posisi SCALE+1, lalu truncate ke SCALE.
        // Contoh SCALE=4: half = 0.00005.
        $half = '0.' . str_repeat('0', self::SCALE) . '5';
        $extended = bcadd($abs, $half, self::SCALE + 1);
        $result = bcadd($extended, '0', self::SCALE);

        if ($negative && bccomp($result, '0', self::SCALE) !== 0) {
            return '-' . $result;
        }
        return $result;
    }

    public static function add(int|float|string ...$vals): string
    {
        $r = '0';
        foreach ($vals as $v) $r = bcadd($r, self::of($v), self::INTERNAL);
        return self::round($r);
    }

    public static function sub(int|float|string $a, int|float|string $b): string
    {
        return self::round(bcsub(self::of($a), self::of($b), self::INTERNAL));
    }

    public static function mul(int|float|string $a, int|float|string $b): string
    {
        return self::round(bcmul(self::of($a), self::of($b), self::INTERNAL));
    }

    public static function div(int|float|string $a, int|float|string $b): string
    {
        if (self::isZero($b)) return '0.0000';
        return self::round(bcdiv(self::of($a), self::of($b), self::INTERNAL));
    }

    public static function cmp(int|float|string $a, int|float|string $b): int
    {
        return bccomp(self::of($a), self::of($b), self::INTERNAL);
    }

    public static function max(int|float|string $a, int|float|string $b): string
    {
        return self::cmp($a, $b) >= 0 ? self::round(self::of($a)) : self::round(self::of($b));
    }

    public static function min(int|float|string $a, int|float|string $b): string
    {
        return self::cmp($a, $b) <= 0 ? self::round(self::of($a)) : self::round(self::of($b));
    }

    /** Format ke SCALE desimal tanpa mengubah nilai (untuk output & kolom DB). */
    public static function fmt(int|float|string|null $v): string
    {
        return self::round(self::of($v));
    }

    /** Bulatkan KE ATAS ke bilangan bulat — hanya untuk satuan pcs. */
    public static function ceilToInt(int|float|string $v): string
    {
        $s = self::of($v);
        $int = bcadd($s, '0', 0);                // truncate ke arah nol
        if (self::cmp($s, $int) > 0) $int = bcadd($int, '1', 0);
        return bcadd($int, '0', self::SCALE);    // "13" → "13.0000"
    }

    public static function isZero(int|float|string $v): bool { return self::cmp($v, 0) === 0; }
    public static function isNeg(int|float|string $v): bool  { return self::cmp($v, 0) < 0; }
    public static function isPos(int|float|string $v): bool  { return self::cmp($v, 0) > 0; }
}