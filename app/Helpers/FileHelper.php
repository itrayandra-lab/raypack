<?php

namespace App\Helpers;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Support\Facades\RateLimiter;

class FileHelper
{
    const MAX_FILE_SIZE = 200;
    const MAX_IMAGE_SIZE = 10;

    const ALLOWED_EXTENSIONS = ['jpg','jpeg','png','gif','webp','ico','svg','pdf','doc','docx','ppt','pptx','xls','xlsx'];
    const ALLOWED_MIMES = [
        'image/jpeg','image/png','image/gif','image/webp','image/x-icon',
        'image/vnd.microsoft.icon','image/svg+xml','application/pdf',
        'application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-powerpoint','application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/vnd.ms-excel','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    ];
    const FORBIDDEN_EXTENSIONS = ['php','php3','php4','php5','phtml','exe','sh','bat','js','jar','apk'];

    private static function getRateLimiterKey()
    {
        $user = Auth::user();
        return 'upload_fail:'.($user ? $user->id : request()->ip());
    }

    private static function checkRateLimit()
    {
        $key = self::getRateLimiterKey();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            abort(429, "Terlalu banyak percobaan upload gagal. Coba lagi dalam ".gmdate('i\m s\s', $seconds).".");
        }
    }

    private static function incrementRateLimit()
    {
        $key = self::getRateLimiterKey();
        RateLimiter::hit($key, 1800);
    }

    private static function validateFile($file)
    {
        if (!$file || !$file->isValid()) {
            self::incrementRateLimit();
            throw new \Exception('File tidak valid atau rusak.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (in_array($extension, self::FORBIDDEN_EXTENSIONS)) {
            self::incrementRateLimit();
            throw new \Exception('Ekstensi file dilarang.');
        }

        if (!in_array($extension, self::ALLOWED_EXTENSIONS)) {
            self::incrementRateLimit();
            throw new \Exception('Ekstensi tidak diizinkan.');
        }

        if (!in_array($file->getMimeType(), self::ALLOWED_MIMES)) {
            self::incrementRateLimit();
            throw new \Exception('Tipe MIME tidak diizinkan.');
        }

        $sizeMb = $file->getSize() / 1024 / 1024;

        if (str_starts_with($file->getMimeType(), 'image/')) {
            if ($sizeMb > self::MAX_IMAGE_SIZE) {
                self::incrementRateLimit();
                throw new PostTooLargeException('Gambar maksimal '.self::MAX_IMAGE_SIZE.' MB');
            }
        } elseif ($sizeMb > self::MAX_FILE_SIZE) {
            self::incrementRateLimit();
            throw new PostTooLargeException('File maksimal '.self::MAX_FILE_SIZE.' MB');
        }

        return true;
    }

    private static function validateFileContent($file)
    {
        $path = $file->getPathname();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->file($path);

        if (!in_array($detected, self::ALLOWED_MIMES)) {
            self::incrementRateLimit();
            throw new \Exception('Isi file tidak sesuai MIME yang diizinkan.');
        }

        if (str_starts_with($detected, 'image/')) {
            $imageSize = @getimagesize($path);
            if (!$imageSize) {
                self::incrementRateLimit();
                throw new \Exception('File bukan gambar yang valid.');
            }
            if ($imageSize[0] > 10000 || $imageSize[1] > 10000) {
                self::incrementRateLimit();
                throw new \Exception('Dimensi gambar terlalu besar.');
            }
        }

        return true;
    }

    public static function saveFile($file, $folder = 'general', $nameFile = 'file')
    {
        self::checkRateLimit();

        try {
            self::validateFile($file);
            self::validateFileContent($file);

            RateLimiter::clear(self::getRateLimiterKey());

            $nameFile = strtolower(preg_replace('/[^a-z0-9]+/', '_', $nameFile));
            $extension = $file->getClientOriginalExtension();
            $randomName = $nameFile.'_'.Str::random(12).'.'.$extension;

            $disk = Storage::disk('public');
            $path = $disk->putFileAs($folder, $file, $randomName);

            $user = Auth::user();
            Log::info('File uploaded', [
                'user' => $user?->id,
                'email' => $user?->email,
                'folder' => $folder,
                'file' => $path,
                'size_mb' => round($file->getSize()/1024/1024, 2)
            ]);

            return 'storage/'.$path;
        } catch (\Exception $e) {
            self::incrementRateLimit();
            self::checkRateLimit();
            abort(500, $e->getMessage());
        }
    }

    public static function deleteFile($filePath)
    {
        if (!$filePath) return true;

        $path = str_replace('storage/', '', $filePath);
        return Storage::disk('public')->delete($path);
    }
}