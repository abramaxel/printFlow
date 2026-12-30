<?php
namespace App\Support;

class Watermark
{
    /** PNG transparan berisi teks miring, untuk latar belakang PDF. */
    public static function png(string $text, array $rgb, int $alpha = 110): ?string
    {
        if (!function_exists('imagecreatetruecolor')) return null;
        $w = 1600; $h = 900;
        $im = imagecreatetruecolor($w, $h);
        imagesavealpha($im, true);
        imagealphablending($im, false);
        $trans = imagecolorallocatealpha($im, 0, 0, 0, 127);
        imagefill($im, 0, 0, $trans);
        imagealphablending($im, true);
        $col = imagecolorallocatealpha($im, $rgb[0], $rgb[1], $rgb[2], $alpha);

        $font = self::font();
        if ($font) {
            $size = 168;
            $box = imagettfbbox($size, 0, $font, $text);
            $x = (int) round($w / 2 - ($box[0] + $box[2]) / 2);
            $y = (int) round($h / 2 - ($box[7] + $box[1]) / 2);
            imagettftext($im, $size, 0, $x, $y, $col, $font, $text);
        } else {
            $tw = imagefontwidth(5) * strlen($text);
            imagestring($im, 5, (int) (($w - $tw) / 2), (int) ($h / 2 - 8), $text, $col);
            $up = imagescale($im, $w * 2, $h * 2, IMG_BICUBIC);
            $im = $up; $w *= 2; $h *= 2;
        }

        $rot = imagerotate($im, 28, $trans);
        if (!$rot) return null;
        imagesavealpha($rot, true);
        ob_start(); imagepng($rot); $bin = ob_get_clean();
        return $bin ?: null;
    }

    private static function font(): ?string
    {
        foreach ([
            base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf'),
            base_path('vendor/dompdf/dompdf/resources/fonts/DejaVuSans-Bold.ttf'),
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        ] as $p) if (is_file($p)) return $p;
        return null;
    }
}
