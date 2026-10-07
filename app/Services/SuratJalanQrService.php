<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * QR Code surat jalan dengan logo di tengah (khusus surat jalan).
 * Hasil di-cache di storage/app/public/qr/sj/ agar tidak request
 * ulang ke API QR setiap dibuka.
 */
class SuratJalanQrService
{
    protected string $disk = 'public';
    protected string $dir = 'qr/sj';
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
     * Ambil (atau buat) file PNG QR ber-logo untuk satu URL.
     * Return path relatif terhadap disk public, atau null bila gagal.
     */
    public function imageFor(string $url, string $key): ?string
    {
        $safe = preg_replace('/[^A-Za-z0-9_-]/', '', $key);
        $path = $this->dir . '/' . $safe . '.png';

        if (Storage::disk($this->disk)->exists($path)) {
            return $path;
        }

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

        Storage::disk($this->disk)->makeDirectory($this->dir);
        $tmp = tempnam(sys_get_temp_dir(), 'qrsj_') . '.png';
        imagepng($qrImage, $tmp);
        imagedestroy($qrImage);
        Storage::disk($this->disk)->put($path, file_get_contents($tmp));
        @unlink($tmp);

        return $path;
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
