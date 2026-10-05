<?php

namespace App\Services;

use App\Imports\EmployeeImport;
use App\Exports\EmployeeTemplateExport;
use Illuminate\Http\UploadedFile;

class EmployeeImportService
{
    public function processImport(UploadedFile $file)
    {
        $import = new EmployeeImport();
        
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
        $export = new EmployeeTemplateExport();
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

    private function generateSuccessMessage(EmployeeImport $import)
    {
        $successCount = $import->getSuccessCount();
        $errorCount = $import->getErrorCount();
        
        if ($errorCount === 0) {
            return "Import berhasil! {$successCount} data karyawan berhasil diimpor.";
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
            'Kolom wajib: NIK, Nama Lengkap, Kode Divisi, Kode Perusahaan, Status',
            'NIK harus unik dan belum terdaftar',
            'Jenis Kelamin diisi L (Laki-laki) atau P (Perempuan)',
            'Agama, Pendidikan: pilih dari dropdown yang tersedia',
            'Tanggal Lahir, Tanggal Bergabung, Tanggal Selesai Kontrak: format YYYY-MM-DD',
            'Email harus format yang valid jika diisi',
            'Hapus data contoh sebelum mengisi data sebenarnya'
        ];
    }
}
