<?php

namespace App\Services;

use App\Imports\PermissionImportSafe;
use App\Exports\PermissionTemplateExport;
use Illuminate\Http\UploadedFile;

class PermissionImportService
{
    public function import(UploadedFile $file)
    {
        $import = new PermissionImportSafe();
        $import->import($file);
        
        $summary = $import->getSummary();
        
        return [
            'success' => true, // Selalu success karena kita handle semua error
            'summary' => $summary,
            'errors' => $import->getErrors(),
            'message' => $this->generateMessage($import)
        ];
    }

    public function downloadTemplate()
    {
        $export = new PermissionTemplateExport();
        return $export->download();
    }

    private function generateMessage(PermissionImportSafe $import)
    {
        $summary = $import->getSummary();
        
        $messages = [];
        
        if ($summary['success'] > 0) {
            $messages[] = "{$summary['success']} permissions baru berhasil dibuat";
        }
        
        if ($summary['updated'] > 0) {
            $messages[] = "{$summary['updated']} permissions berhasil diperbarui";
        }
        
        if ($summary['skipped'] > 0) {
            $messages[] = "{$summary['skipped']} permissions dilewati (sudah ada atau kosong)";
        }
        
        if ($summary['errors'] > 0) {
            $messages[] = "{$summary['errors']} permissions gagal diproses";
        }
        
        if (empty($messages)) {
            return "Tidak ada data yang diproses.";
        }
        
        return "Import selesai: " . implode(', ', $messages) . ".";
    }
}