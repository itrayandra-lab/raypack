<?php

namespace App\Services;

class QrService
{
    public const API_URL = 'https://api.qrserver.com/v1/create-qr-code/';

    protected array $defaults = [
        'size' => 500,
        'ecc' => 'M',
        'margin' => null,
        'qzone' => null,
        'color_dark' => null,
        'color_light' => null,
        'logo' => null,
        'logo_ratio' => 0.35,
    ];

    public function imageUrl(string $data, array $opts = []): string
    {
        $options = $this->options($opts);

        $size = max(50, min(1000, (int) $options['size']));
        $ecc = strtoupper((string) $options['ecc']);
        if (!in_array($ecc, ['L', 'M', 'Q', 'H'], true)) {
            $ecc = 'M';
        }

        $params = [
            'size' => $size . 'x' . $size,
            'ecc' => $ecc,
            'data' => $data,
        ];

        if ($options['margin'] !== null) {
            $params['margin'] = $options['margin'];
        }
        if ($options['qzone'] !== null) {
            $params['qzone'] = $options['qzone'];
        }
        if ($options['color_dark'] !== null) {
            $params['color'] = ltrim((string) $options['color_dark'], '#');
        }
        if ($options['color_light'] !== null) {
            $params['bgcolor'] = ltrim((string) $options['color_light'], '#');
        }

        return self::API_URL . '?' . http_build_query($params);
    }

    public function png(string $data, array $opts = []): ?string
    {
        $options = $this->options($opts);

        $content = @file_get_contents($this->imageUrl($data, $opts));
        if (!$content) {
            return null;
        }

        $image = @imagecreatefromstring($content);
        if (!$image) {
            return null;
        }

        if ($options['logo'] !== false) {
            $this->overlayLogo($image, $options['logo'], (float) $options['logo_ratio']);
        }

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return ($png === false || $png === '') ? null : $png;
    }

    public function dataUri(string $data, array $opts = []): ?string
    {
        $png = $this->png($data, $opts);

        return $png ? 'data:image/png;base64,' . base64_encode($png) : null;
    }

    public function tempFile(string $data, array $opts = []): ?string
    {
        $png = $this->png($data, $opts);
        if (!$png) {
            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'qr_') . '.png';

        return @file_put_contents($path, $png) !== false ? $path : null;
    }

    protected function options(array $opts): array
    {
        $options = $this->defaults;

        foreach ($opts as $key => $value) {
            if (array_key_exists($key, $options) && $value !== null) {
                $options[$key] = $value;
            }
        }

        if ($options['logo'] === null) {
            $options['logo'] = $this->defaultLogo();
        }

        return $options;
    }

    protected function defaultLogo(): ?string
    {
        foreach ([
            'assets/logo-qr-lunaray-wm.png',
            'assets/logo-qr-lunaray.png',
            'assets/logo.png',
        ] as $file) {
            if (file_exists(public_path($file))) {
                return public_path($file);
            }
        }

        return null;
    }

    protected function overlayLogo($image, ?string $logo, float $ratio): void
    {
        if (!$logo || !file_exists($logo)) {
            return;
        }

        $mark = @imagecreatefrompng($logo);
        if (!$mark) {
            $mark = @imagecreatefromstring(@file_get_contents($logo));
        }
        if (!$mark) {
            return;
        }

        $qrW = imagesx($image);
        $qrH = imagesy($image);
        $logoW = imagesx($mark);
        $logoH = imagesy($mark);

        $ratio = max(0.05, min(0.6, $ratio));
        $logoQrW = (int) ($qrW * $ratio);
        $scale = $logoQrW / max(1, $logoW);
        $logoQrH = (int) ($logoH * $scale);
        $dstX = (int) (($qrW - $logoQrW) / 2);
        $dstY = (int) (($qrH - $logoQrH) / 2);

        $white = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, $dstX - 6, $dstY - 6, $dstX + $logoQrW + 6, $dstY + $logoQrH + 6, $white);
        imagecopyresampled($image, $mark, $dstX, $dstY, 0, 0, $logoQrW, $logoQrH, $logoW, $logoH);
        imagedestroy($mark);
    }
}
