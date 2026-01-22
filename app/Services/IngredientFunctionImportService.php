<?php

namespace App\Services;

use App\Imports\IngredientFunctionImport;
use App\Exports\IngredientFunctionTemplateExport;
use Illuminate\Http\UploadedFile;

class IngredientFunctionImportService
{
    public function processImport(UploadedFile $file)
    {
        $import = new IngredientFunctionImport();
        
        try {
            $import->import($file);
            
            return [
                'success' => true,
                'message' => $this->generateSuccessMessage($import),
                'data' => [
                    'success_count' => $import->getSuccessCount(),
                    'error_count' => $import->getErrorCount(),
                    'errors' => $import->getErrors()
                ]
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    public function downloadTemplate()
    {
        $export = new IngredientFunctionTemplateExport();
        return $export->download();
    }

    public function validateFile(UploadedFile $file)
    {
        $allowedExtensions = ['xlsx', 'xls'];
        $extension = $file->getClientOriginalExtension();
        
        if (!in_array(strtolower($extension), $allowedExtensions)) {
            return [
                'valid' => false,
                'message' => 'File harus berformat Excel (.xlsx atau .xls)'
            ];
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            return [
                'valid' => false,
                'message' => 'Ukuran file maksimal 5MB'
            ];
        }

        return [
            'valid' => true,
            'message' => 'File valid'
        ];
    }

    private function generateSuccessMessage(IngredientFunctionImport $import)
    {
        $successCount = $import->getSuccessCount();
        $errorCount = $import->getErrorCount();
        
        if ($errorCount === 0) {
            return "Import berhasil! {$successCount} data fungsi bahan berhasil diimpor.";
        } else {
            return "Import selesai dengan {$successCount} data berhasil dan {$errorCount} data gagal.";
        }
    }

    public function getImportInstructions()
    {
        return [
            'Format file harus Excel (.xlsx atau .xls)',
            'Ukuran file maksimal 5MB',
            'Baris pertama adalah header (jangan diubah)',
            'Kolom wajib: Nama Fungsi, Kode Fungsi',
            'Kode fungsi harus unik dan belum terdaftar',
            'Deskripsi bersifat opsional',
            'Gunakan nama fungsi yang jelas dan mudah dipahami',
            'Hapus data contoh sebelum mengisi data sebenarnya'
        ];
    }
}