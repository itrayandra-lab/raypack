<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class CoaImagePrintFpdf extends Fpdf
{
    protected $imagePath;
    protected $imageName;

    public function __construct(string $imagePath, string $imageName = 'COA')
    {
        parent::__construct('P', 'mm', 'A4'); // selalu Portrait A4
        $this->imagePath = $imagePath;
        $this->imageName = $imageName;
    }

    public function build()
    {
        $this->SetMargins(0, 0, 0);
        $this->SetAutoPageBreak(false);
        $this->AddPage();

        $pageW = 210;
        $pageH = 297;
        $pad   = 6; // padding agar gambar tidak menempel tepi kertas
        $usableW = $pageW - 2 * $pad;
        $usableH = $pageH - 2 * $pad;

        $imgPath = $this->imagePath;
        $tempRotated = null;

        if ($imgPath && is_file($imgPath)) {
            $size = @getimagesize($imgPath);
            if ($size && !empty($size[0]) && !empty($size[1])) {
                $imgW = $size[0];
                $imgH = $size[1];

                // ─── Normalisasi rotasi berdasarkan EXIF Orientation (foto HP sering miring) ───
                $orientation = 1;
                if (function_exists('exif_read_data')) {
                    $exif = @exif_read_data($imgPath);
                    if ($exif && isset($exif['Orientation'])) {
                        $orientation = (int) $exif['Orientation'];
                    }
                }

                $rotatedPath = $this->maybeRotateImage($imgPath, $orientation, $tempRotated);
                if ($rotatedPath) {
                    $imgPath = $rotatedPath;
                    $size = @getimagesize($imgPath);
                    if ($size) {
                        $imgW = $size[0];
                        $imgH = $size[1];
                    }
                }

                // ─── Skala proporsional agar selalu muat di kertas Portrait ───
                $ratio = $imgW / $imgH;

                $pdfW = $usableW;
                $pdfH = $usableW / $ratio;

                if ($pdfH > $usableH) {
                    $pdfH = $usableH;
                    $pdfW = $usableH * $ratio;
                }

                $x = ($pageW - $pdfW) / 2;
                $y = ($pageH - $pdfH) / 2;

                $this->Image($imgPath, $x, $y, $pdfW, $pdfH);

                if ($tempRotated && is_file($tempRotated)) {
                    @unlink($tempRotated);
                }
            }
        }

        return $this->Output('S', $this->getFilename());
    }

    /**
     * Putar file gambar berdasarkan EXIF Orientation agar hasilnya selalu lurus (upright).
     * Mengembalikan path file sementara yang telah diputar, atau null jika tidak perlu diputar.
     */
    protected function maybeRotateImage(string $path, int $orientation, string &$tempPathOut): ?string
    {
        $tempPathOut = null;

        $rotateMap = [
            3 => 180,  // terbalik
            6 => 90,   // putar 90 derajat searah jarum jam
            8 => 270,  // putar 270 derajat searah jarum jam (90 berlawanan)
        ];

        if (!isset($rotateMap[$orientation])) {
            return null; // 1 = normal, tidak perlu diputar
        }

        if (!function_exists('imagerotate')) {
            return null;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $create = match ($ext) {
            'jpg', 'jpeg' => 'imagecreatefromjpeg',
            'png' => 'imagecreatefrompng',
            'gif' => 'imagecreatefromgif',
            'webp' => 'imagecreatefromwebp',
            default => null,
        };

        if (!$create || !function_exists($create)) {
            return null;
        }

        $src = $create($path);
        if (!$src) {
            return null;
        }

        $angle = $rotateMap[$orientation];
        $rotated = imagerotate($src, $angle, 0);
        if (!$rotated) {
            imagedestroy($src);
            return null;
        }

        $tempPathOut = tempnam(sys_get_temp_dir(), 'coa_rot_') . '.' . $ext;
        $saved = match ($ext) {
            'png' => imagepng($rotated, $tempPathOut),
            'gif' => imagegif($rotated, $tempPathOut),
            'webp' => function_exists('imagewebp') ? imagewebp($rotated, $tempPathOut, 90) : false,
            default => imagejpeg($rotated, $tempPathOut, 90),
        };

        imagedestroy($src);
        imagedestroy($rotated);

        return $saved ? $tempPathOut : null;
    }

    public function getFilename()
    {
        $safe = preg_replace('/[^A-Za-z0-9_-]/', '_', $this->imageName);
        return 'COA_' . $safe . '_' . date('Ymd') . '.pdf';
    }
}
