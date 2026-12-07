<?php

namespace App\Services;

use App\Imports\CustomerImport;
use App\Exports\CustomerTemplateExport;
use Illuminate\Http\UploadedFile;

class CustomerImportService
{
    public function processImport(UploadedFile $file)
    {
        $import = new CustomerImport();
        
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
        $export = new CustomerTemplateExport();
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

    private function generateSuccessMessage(CustomerImport $import)
    {
        $successCount = $import->getSuccessCount();
        $errorCount = $import->getErrorCount();
        
        if ($errorCount === 0) {
            return "Import berhasil! {$successCount} data customer berhasil diimpor.";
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
            'Kolom wajib: Nama Customer, Kode Customer, Alamat, NIK Sales PIC',
            'Kode Customer di file tidak dipakai: kode dibuat otomatis dari Nama Customer (3 karakter, unik)',
            'NIK Sales PIC harus sudah terdaftar sebagai karyawan',
            'Gunakan dropdown untuk memastikan data valid',
            'Hapus data contoh sebelum mengisi data sebenarnya'
        ];
    }
}