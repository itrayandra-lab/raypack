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
        $tempRotated = '';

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
        $tempPathOut = '';

        $rotateMap = [
            3 => 180,  // terbalik (upside down)
            // imagerotate() memutar BERLAWANAN arah jarum jam. EXIF 6 = perlu diputar 90° CW,
            // EXIF 8 = perlu diputar 90° CCW.
            6 => 270,
            8 => 90,
        ];

        error_log('[CoaImagePrintFpdf] maybeRotateImage path=' . $path . ' orientation=' . $orientation);

        if (!isset($rotateMap[$orientation])) {
            return null; // 1 = normal, tidak perlu diputar
        }

        $angle = $rotateMap[$orientation];
        $ext   = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $create = match ($ext) {
            'jpg', 'jpeg' => 'imagecreatefromjpeg',
            'png' => 'imagecreatefrompng',
            'gif' => 'imagecreatefromgif',
            'webp' => 'imagecreatefromwebp',
            default => null,
        };

        if (!$create || !function_exists($create)) {
            error_log('[CoaImagePrintFpdf] imagecreate not available for ext=' . $ext);
            return null;
        }

        $src = $create($path);
        if (!$src) {
            error_log('[CoaImagePrintFpdf] imagecreatefrom failed for path=' . $path);
            return null;
        }

        $rotated = null;
        $usedFlip = false;

        // Coba imagerotate terlebih dahulu
        if (function_exists('imagerotate')) {
            $rotated = imagerotate($src, $angle, 0);
        }

        // Fallback untuk orientation 3 (180°) kalau imagerotate tidak tersedia/gagal:
        // imageflip horizontal + vertikal = sama dengan rotate 180
        if (!$rotated && $orientation === 3 && function_exists('imageflip')) {
            $rotated = imageflip($src, IMG_FLIP_BOTH);
            $usedFlip = true;
        }

        if (!$rotated) {
            imagedestroy($src);
            error_log('[CoaImagePrintFpdf] rotation failed for path=' . $path . ' orientation=' . $orientation);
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

        error_log('[CoaImagePrintFpdf] rotation saved=' . ($saved ? 'yes' : 'no') . ' tempPathOut=' . $tempPathOut . ' flip=' . ($usedFlip ? 'yes' : 'no'));

        return $saved ? $tempPathOut : null;
    }

    public function getFilename()
    {
        $safe = preg_replace('/[^A-Za-z0-9_-]/', '_', $this->imageName);
        return 'COA_' . $safe . '_' . date('Ymd') . '.pdf';
    }
}
