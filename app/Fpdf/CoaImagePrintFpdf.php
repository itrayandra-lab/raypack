<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class CoaImagePrintFpdf extends Fpdf
{
    protected $imagePath;
    protected $imageName;

    public function __construct(string $imagePath, string $imageName = 'COA')
    {
        parent::__construct('P', 'mm', 'A4');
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

        if ($this->imagePath && is_file($this->imagePath)) {
            $size = @getimagesize($this->imagePath);
            if ($size && !empty($size[0]) && !empty($size[1])) {
                $imgW = $size[0];
                $imgH = $size[1];
                $ratio = $imgW / $imgH;

                $pdfW = $pageW;
                $pdfH = $pageW / $ratio;

                if ($pdfH > $pageH) {
                    $pdfH = $pageH;
                    $pdfW = $pageH * $ratio;
                }

                $x = ($pageW - $pdfW) / 2;
                $y = ($pageH - $pdfH) / 2;

                $this->Image($this->imagePath, $x, $y, $pdfW, $pdfH);
            }
        }

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        $safe = preg_replace('/[^A-Za-z0-9_-]/', '_', $this->imageName);
        return 'COA_' . $safe . '_' . date('Ymd') . '.pdf';
    }
}
