<?php

use App\Services\QrService;

if (!function_exists('qr_service')) {
    function qr_service(): QrService
    {
        return app(QrService::class);
    }
}

if (!function_exists('qr_image_url')) {
    function qr_image_url(string $data, array $opts = []): string
    {
        return qr_service()->imageUrl($data, $opts);
    }
}

if (!function_exists('qr_png')) {
    function qr_png(string $data, array $opts = []): ?string
    {
        return qr_service()->png($data, $opts);
    }
}

if (!function_exists('qr_data_uri')) {
    function qr_data_uri(string $data, array $opts = []): ?string
    {
        return qr_service()->dataUri($data, $opts);
    }
}

if (!function_exists('qr_temp_file')) {
    function qr_temp_file(string $data, array $opts = []): ?string
    {
        return qr_service()->tempFile($data, $opts);
    }
}
