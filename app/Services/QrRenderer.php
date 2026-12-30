<?php
namespace App\Services;

/** Penghasil QR PNG yang tahan perbedaan versi library. */
class QrRenderer
{
    public static function png(string $payload): ?string
    {
        // 1) chillerlan: temukan kelas output GD-PNG apa pun namanya
        try {
            if (class_exists(\chillerlan\QRCode\QRCode::class)) {
                $out = null;
                foreach (glob(base_path('vendor/chillerlan/php-qrcode/src/Output/*.php')) ?: [] as $f) {
                    $b = basename($f, '.php');
                    if (stripos($b,'gdimage') !== false && stripos($b,'png') !== false) {
                        $cls = 'chillerlan\\QRCode\\Output\\'.$b;
                        if (class_exists($cls)) { $out = $cls; break; }
                    }
                }
                if ($out) {
                    $ecc = class_exists(\chillerlan\QRCode\Common\EccLevel::class)
                        ? \chillerlan\QRCode\Common\EccLevel::M : 'M';
                    $opts = new \chillerlan\QRCode\QROptions([
                        'outputType'   => $out,
                        'eccLevel'     => $ecc,
                        'scale'        => 6,
                        'addQuietzone' => true,
                    ]);
                    $data = (new \chillerlan\QRCode\QRCode($opts))->render($payload);
                    if (str_starts_with($data,'data:')) $data = base64_decode(substr($data, strpos($data,',')+1));
                    if (substr($data,1,3) === 'PNG') return $data;
                }
            }
        } catch (\Throwable $e) {}

        // 2) bacon + imagick
        try {
            if (extension_loaded('imagick')
                && class_exists(\BaconQrCode\Writer::class)
                && class_exists(\BaconQrCode\Renderer\Image\ImagickImageBackEnd::class)) {
                $r = new \BaconQrCode\Renderer\ImageRenderer(
                    new \BaconQrCode\Renderer\RendererStyle\RendererStyle(420, 1),
                    new \BaconQrCode\Renderer\Image\ImagickImageBackEnd()
                );
                $data = (new \BaconQrCode\Writer($r))->writeString($payload);
                if (substr($data,1,3) === 'PNG') return $data;
            }
        } catch (\Throwable $e) {}

        return null;
    }

    public static function engine(): string
    {
        foreach (glob(base_path('vendor/chillerlan/php-qrcode/src/Output/*.php')) ?: [] as $f) {
            $b = basename($f,'.php');
            if (stripos($b,'gdimage') !== false && stripos($b,'png') !== false) return 'chillerlan/'.$b;
        }
        if (extension_loaded('imagick')) return 'bacon/imagick';
        return 'TIDAK ADA';
    }
}
