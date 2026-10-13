<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Proxy kompresi gambar ke layanan eksternal (API key tetap di server).
 * Dipakai oleh upload file stabtest admin maupun halaman publik.
 */
class ImageCompressionHelper
{
    /**
     * @return array{success: bool, status?: int, message?: string, body?: string, content_type?: string}
     */
    public static function compress(UploadedFile $file, string $quality): array
    {
        $url = config('services.image_compression.url');
        $key = config('services.image_compression.key');

        if (!$url || !$key) {
            return ['success' => false, 'status' => 500, 'message' => 'Layanan kompresi belum dikonfigurasi.'];
        }

        $primaryFormat = (string) config('services.image_compression.format', 'webp');
        $formats = array_values(array_unique([$primaryFormat, 'jpg']));

        $response = null;
        $lastError = 'Gagal menghubungi layanan kompresi.';

        foreach ($formats as $format) {
            try {
                $response = Http::timeout(30)
                    ->withHeaders(['X-API-KEY' => $key])
                    ->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
                    ->post($url, [
                        'quality' => $quality,
                        'format'  => $format,
                    ]);
            } catch (\Throwable $e) {
                $lastError = 'Gagal menghubungi layanan kompresi.';
                $response = null;
                continue;
            }

            if ($response->successful()) {
                break;
            }

            $lastError = 'Kompresi gagal (HTTP ' . $response->status() . ').';
        }

        if (!$response || !$response->successful()) {
            return ['success' => false, 'status' => 422, 'message' => $lastError];
        }

        $binary = $response->body();
        if (!$binary || strlen($binary) < 100) {
            return ['success' => false, 'status' => 422, 'message' => 'Hasil kompresi tidak valid.'];
        }

        $contentType = (string) ($response->header('Content-Type') ?: 'image/webp');
        if (!str_starts_with($contentType, 'image/')) {
            $contentType = 'image/webp';
        }

        return [
            'success'      => true,
            'body'         => $binary,
            'content_type' => $contentType,
        ];
    }
}
