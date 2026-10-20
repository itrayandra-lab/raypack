<?php

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\Result\ResultInterface;

/**
 * Generator QR lokal (endroid/qr-code) - tanpa API remote, tanpa file wajib.
 * - qr_generate_png()         : string binary PNG (untuk FPDF / disimpan sendiri)
 * - qr_generate_data_uri()    : "data:image/png;base64,..." (langsung ke <img src>)
 * - qr_generate_temp_file()   : path file temp PNG (otomatis dipakai lalu di-unlink)
 * - qr_generate_stream_response() : response HTTP inline (preview di browser, TIDAK terdownload)
 */
class QRGenerateHelper
{
    protected const DEFAULTS = [
        'size'        => 500,       // px, 50..2000
        'margin'      => 10,        // px quiet zone
        'ecc'         => 'M',       // L / M / Q / H
        'color_dark'  => '#000000',
        'color_light' => '#ffffff',
        'logo'        => null,      // null = assets/logo.png, false = tanpa logo, string = path logo
        'logo_ratio'  => 0.2,       // lebar logo relatif terhadap QR (jangan > 0.25 agar tetap ter-scan)
    ];

    public static function png(string $data, array $opts = []): ?string
    {
        $options = self::options($opts);
        $result = self::build($data, $options);
        if (!$result) {
            return null;
        }

        // Flatten dulu ke latar putih solid (endroid menghasilkan piksel
        // transparan yang ter-render hitam di PDF), baru overlay logo.
        $png = self::flattenOnWhite($result->getString());

        return self::overlayLogo($png, $options);
    }

    public static function dataUri(string $data, array $opts = []): ?string
    {
        $png = self::png($data, $opts);

        return $png ? 'data:image/png;base64,' . base64_encode($png) : null;
    }

    public static function tempFile(string $data, array $opts = []): ?string
    {
        $png = self::png($data, $opts);
        if (!$png) {
            return null;
        }

        $base = tempnam(sys_get_temp_dir(), 'qr_gen_');
        if ($base === false) {
            return null;
        }

        $path = $base . '.png';
        if (@file_put_contents($path, $png) === false) {
            @unlink($base);
            return null;
        }

        @unlink($base); // hapus file kosong hasil tempnam

        return $path;
    }

    /**
     * Preview QR di browser (Content-Disposition: inline) - gambar tampil
     * langsung di tab tanpa proses download.
     */
    public static function streamResponse(string $data, array $opts = [])
    {
        $png = self::png($data, $opts);
        if (!$png) {
            abort(500, 'Gagal generate QR.');
        }

        return response($png, 200, [
            'Content-Type'        => 'image/png',
            'Content-Disposition' => 'inline; filename="qr.png"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    protected static function options(array $opts): array
    {
        $options = self::DEFAULTS;
        foreach ($opts as $key => $value) {
            if (array_key_exists($key, $options) && $value !== null) {
                $options[$key] = $value;
            }
        }

        return $options;
    }

    protected static function build(string $data, array $options): ?ResultInterface
    {
        if ($data === '') {
            return null;
        }

        try {
            // Logo TIDAK dipakai oleh endroid: punchout-nya menghasilkan piksel
            // transparan yang ter-render hitam di PDF. Overlay logo dilakukan
            // sendiri di overlayLogo() dengan latar putih solid (opaque).
            return (new Builder())
                ->data($data)
                ->errorCorrectionLevel(self::ecc($options['ecc']))
                ->size(max(50, min(2000, (int) $options['size'])))
                ->margin(max(0, (int) $options['margin']))
                ->foregroundColor(self::color($options['color_dark']))
                ->backgroundColor(self::color($options['color_light']))
                ->build();
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    /**
     * Komposit PNG (mungkin punya alpha) di atas kanvas putih opaque,
     * agar hasil akhir bebas transparansi.
     */
    protected static function flattenOnWhite(string $png): string
    {
        $img = @imagecreatefromstring($png);
        if (!$img) {
            return $png;
        }

        if (!imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }

        $w = imagesx($img);
        $h = imagesy($img);

        $canvas = imagecreatetruecolor($w, $h);
        $white  = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagealphablending($canvas, true);
        imagecopy($canvas, $img, 0, 0, 0, 0, $w, $h);
        imagedestroy($img);

        ob_start();
        imagepng($canvas);
        $out = ob_get_clean();
        imagedestroy($canvas);

        return ($out === false || $out === '') ? $png : $out;
    }

    /**
     * Overlay logo di tengah QR: kotak putih solid (pad) + logo di-resize.
     * PNG hasil sepenuhnya opaque - aman untuk FPDF / browser / PDF viewer.
     */
    protected static function overlayLogo(string $png, array $options): string
    {
        $logoPath = self::logoPath($options['logo']);
        if ($logoPath === '') {
            return $png;
        }

        $image = @imagecreatefromstring($png);
        $logoContents = @file_get_contents($logoPath);
        $logo = $logoContents !== false ? @imagecreatefromstring($logoContents) : false;
        if (!$image || !$logo) {
            if ($image) imagedestroy($image);
            if ($logo) imagedestroy($logo);
            return $png;
        }

        $qrW = imagesx($image);
        $qrH = imagesy($image);

        $ratio = max(0.05, min(0.6, (float) $options['logo_ratio']));
        $logoW = max(24, (int) round($qrW * $ratio));
        $scale = $logoW / max(1, imagesx($logo));
        $logoH = max(1, (int) round(imagesy($logo) * $scale));

        $dx = (int) (($qrW - $logoW) / 2);
        $dy = (int) (($qrH - $logoH) / 2);
        $pad = max(3, (int) round($logoW * 0.08));

        $white = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, $dx - $pad, $dy - $pad, $dx + $logoW + $pad, $dy + $logoH + $pad, $white);

        imagealphablending($image, true);
        imagecopyresampled($image, $logo, $dx, $dy, 0, 0, $logoW, $logoH, imagesx($logo), imagesy($logo));

        imagedestroy($logo);

        ob_start();
        imagepng($image);
        $out = ob_get_clean();
        imagedestroy($image);

        return ($out === false || $out === '') ? $png : $out;
    }

    protected static function ecc(string $level): ErrorCorrectionLevel
    {
        return match (strtoupper($level)) {
            'L' => ErrorCorrectionLevel::Low,
            'Q' => ErrorCorrectionLevel::Quartile,
            'H' => ErrorCorrectionLevel::High,
            default => ErrorCorrectionLevel::Medium,
        };
    }

    protected static function color(string $hex): Color
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            $hex = '000000';
        }

        return new Color(
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        );
    }

    protected static function logoPath($logo): string
    {
        if ($logo === false) {
            return '';
        }

        $path = is_string($logo) ? $logo : public_path('assets/logo.png');

        return (is_file($path) && is_readable($path)) ? $path : '';
    }
}

if (!function_exists('qr_generate_png')) {
    function qr_generate_png(string $data, array $opts = []): ?string
    {
        return QRGenerateHelper::png($data, $opts);
    }
}

if (!function_exists('qr_generate_data_uri')) {
    function qr_generate_data_uri(string $data, array $opts = []): ?string
    {
        return QRGenerateHelper::dataUri($data, $opts);
    }
}

if (!function_exists('qr_generate_temp_file')) {
    function qr_generate_temp_file(string $data, array $opts = []): ?string
    {
        return QRGenerateHelper::tempFile($data, $opts);
    }
}

if (!function_exists('qr_generate_stream_response')) {
    function qr_generate_stream_response(string $data, array $opts = [])
    {
        return QRGenerateHelper::streamResponse($data, $opts);
    }
}
