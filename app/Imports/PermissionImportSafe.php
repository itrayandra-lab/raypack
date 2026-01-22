<?php

namespace App\Imports;

use Spatie\Permission\Models\Permission;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class PermissionImportSafe
{
    protected $errors = [];
    protected $successCount = 0;
    protected $errorCount = 0;
    protected $skippedCount = 0;
    protected $updatedCount = 0;

    public function import(UploadedFile $file)
    {
        try {
            $spreadsheet = IOFactory::load($file->getPathname());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            if (empty($rows)) {
                throw new \Exception('File Excel kosong atau tidak dapat dibaca');
            }

            $headers = array_shift($rows);
            $expectedHeaders = ['Nama Permission', 'Tabel/Prefix', 'Guard Name'];
            
            if (count(array_intersect($expectedHeaders, $headers)) < 2) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $permissionName = trim($data['Nama Permission'] ?? '');
                $tabel = trim($data['Tabel/Prefix'] ?? '');
                $guardName = trim($data['Guard Name'] ?? 'web');

                if (empty($permissionName)) {
                    $this->skippedCount++;
                    continue;
                }

                try {
                    // Gunakan firstOrCreate yang lebih aman
                    $permission = Permission::firstOrCreate(
                        [
                            'name' => $permissionName,
                            'guard_name' => $guardName
                        ],
                        [
                            'tabel' => $tabel ?: null
                        ]
                    );

                    if ($permission->wasRecentlyCreated) {
                        $this->successCount++;
                    } else {
                        // Cek apakah perlu update tabel
                        if ($permission->tabel !== ($tabel ?: null)) {
                            $permission->update(['tabel' => $tabel ?: null]);
                            $this->updatedCount++;
                        } else {
                            $this->skippedCount++;
                        }
                    }

                } catch (\Exception $e) {
                    // Jika tetap error, skip saja
                    $this->skippedCount++;
                }
            }

            return true;
        } catch (\Exception $e) {
            throw new \Exception('Gagal memproses file: ' . $e->getMessage());
        }
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function getSuccessCount()
    {
        return $this->successCount;
    }

    public function getErrorCount()
    {
        return $this->errorCount;
    }

    public function getSkippedCount()
    {
        return $this->skippedCount;
    }

    public function getUpdatedCount()
    {
        return $this->updatedCount;
    }

    public function hasErrors()
    {
        return count($this->errors) > 0;
    }

    public function getSummary()
    {
        return [
            'success' => $this->successCount,
            'updated' => $this->updatedCount,
            'skipped' => $this->skippedCount,
            'errors' => $this->errorCount,
            'total_processed' => $this->successCount + $this->updatedCount + $this->skippedCount + $this->errorCount
        ];
    }
}