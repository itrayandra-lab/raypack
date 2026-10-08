<?php

namespace App\Services;

/**
 * QR Code surat jalan dengan logo di tengah (khusus surat jalan).
 * PNG dibuat on-the-fly, tidak disimpan ke storage.
 */
class SuratJalanQrService
{
    protected string $logoPath;

    public function __construct()
    {
        $this->logoPath = public_path('assets/logo-qr-lunaray-wm.png');
        if (!file_exists($this->logoPath)) {
            $this->logoPath = public_path('assets/logo-qr-lunaray.png');
        }
        if (!file_exists($this->logoPath)) {
            $this->logoPath = public_path('assets/logo.png');
        }
    }

    /**
     * Hasilkan PNG QR ber-logo untuk satu URL (binary), tanpa simpan file.
     */
    public function pngFor(string $url): ?string
    {
        $qrContent = @file_get_contents(
            'https://api.qrserver.com/v1/create-qr-code/?size=500x500&ecc=M&data=' . urlencode($url)
        );
        if (!$qrContent) {
            return null;
        }

        $qrImage = @imagecreatefromstring($qrContent);
        if (!$qrImage) {
            return null;
        }

        $this->overlayLogo($qrImage);

        ob_start();
        imagepng($qrImage);
        $png = ob_get_clean();
        imagedestroy($qrImage);

        return ($png === false || $png === '') ? null : $png;
    }

    protected function overlayLogo($qrImage): void
    {
        if (!file_exists($this->logoPath)) {
            return;
        }
        $logo = @imagecreatefrompng($this->logoPath);
        if (!$logo) {
            $logo = @imagecreatefromstring(@file_get_contents($this->logoPath));
        }
        if (!$logo) {
            return;
        }

        $qrW = imagesx($qrImage);
        $qrH = imagesy($qrImage);
        $logoW = imagesx($logo);
        $logoH = imagesy($logo);

        // Logo ~35% dari lebar QR, proporsional
        $logoQrW = (int) ($qrW * 0.35);
        $scale = $logoQrW / max(1, $logoW);
        $logoQrH = (int) ($logoH * $scale);
        $dstX = (int) (($qrW - $logoQrW) / 2);
        $dstY = (int) (($qrH - $logoQrH) / 2);

        // Kanvas putih di belakang logo agar tetap bisa di-scan
        $white = imagecolorallocate($qrImage, 255, 255, 255);
        imagefilledrectangle($qrImage, $dstX - 6, $dstY - 6, $dstX + $logoQrW + 6, $dstY + $logoQrH + 6, $white);
        imagecopyresampled($qrImage, $logo, $dstX, $dstY, 0, 0, $logoQrW, $logoQrH, $logoW, $logoH);
        imagedestroy($logo);
    }
}
