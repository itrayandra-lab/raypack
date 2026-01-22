<?php

namespace App\Services;

use App\Imports\IngredientInciMapImport;
use App\Exports\IngredientInciMapTemplateExport;
use Illuminate\Http\UploadedFile;

class IngredientInciMapImportService
{
    public function import(UploadedFile $file)
    {
        $import = new IngredientInciMapImport();
        $import->import($file);
        
        return [
            'success' => !$import->hasErrors(),
            'success_count' => $import->getSuccessCount(),
            'error_count' => $import->getErrorCount(),
            'errors' => $import->getErrors(),
            'message' => $this->generateMessage($import)
        ];
    }

    public function downloadTemplate()
    {
        $export = new IngredientInciMapTemplateExport();
        return $export->download();
    }

    private function generateMessage(IngredientInciMapImport $import)
    {
        $successCount = $import->getSuccessCount();
        $errorCount = $import->getErrorCount();
        
        if ($successCount > 0 && $errorCount == 0) {
            return "Import berhasil! {$successCount} data INCI name mapping berhasil diimpor.";
        } elseif ($successCount > 0 && $errorCount > 0) {
            return "Import selesai dengan {$successCount} data berhasil dan {$errorCount} data gagal.";
        } else {
            return "Import gagal! Tidak ada data yang berhasil diimpor.";
        }
    }
}