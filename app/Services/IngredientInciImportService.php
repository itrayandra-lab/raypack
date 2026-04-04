<?php

namespace App\Services;

use App\Imports\IngredientInciImport;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class IngredientInciImportService
{
    public function import(UploadedFile $file): array
    {
        $import = new IngredientInciImport();
        $import->import($file);

        $success = $import->getSuccessCount();
        $errors  = $import->getErrorCount();

        if ($success > 0 && $errors === 0) {
            $message = "Import berhasil! {$success} INCI name berhasil diimpor.";
        } elseif ($success > 0) {
            $message = "Import selesai: {$success} berhasil, {$errors} gagal.";
        } else {
            $message = "Import gagal! Tidak ada data yang berhasil diimpor.";
        }

        return [
            'success'       => !$import->hasErrors(),
            'success_count' => $success,
            'error_count'   => $errors,
            'errors'        => $import->getErrors(),
            'message'       => $message,
        ];
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Import');

        // Header
        $headers = ['id', 'ingredient_master_id', 'inci_name', 'percentage_breakdown', 'function_id', 'created_at', 'updated_at'];
        foreach ($headers as $col => $header) {
            $cell = chr(65 + $col) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->getFont()->setBold(true);
        }

        // Contoh baris
        $examples = [
            ['', 36, 'butylene glycol', 100, 24, '', ''],
            ['', 37, 'fragrance',       100,  6, '', ''],
        ];
        foreach ($examples as $r => $row) {
            foreach ($row as $c => $val) {
                $sheet->setCellValue(chr(65 + $c) . ($r + 2), $val);
            }
        }

        // Auto width
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer   = new Xlsx($spreadsheet);
        $filename = 'template_import_inci_name.xlsx';
        $tmpPath  = tempnam(sys_get_temp_dir(), 'inci_') . '.xlsx';
        $writer->save($tmpPath);

        return response()->download($tmpPath, $filename)->deleteFileAfterSend(true);
    }
}
