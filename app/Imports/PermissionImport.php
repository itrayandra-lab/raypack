<?php

namespace App\Imports;

use Spatie\Permission\Models\Permission;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PermissionImport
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
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ['Nama Permission tidak boleh kosong']
                    ];
                    $this->errorCount++;
                    continue;
                }

                $validator = Validator::make([
                    'name' => $permissionName,
                    'tabel' => $tabel,
                    'guard_name' => $guardName
                ], [
                    'name' => 'required|string|max:255',
                    'tabel' => 'nullable|string|max:255',
                    'guard_name' => 'required|string|max:255'
                ]);

                if ($validator->fails()) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => $validator->errors()->all()
                    ];
                    $this->errorCount++;
                    continue;
                }

                // Cek apakah permission sudah ada SEBELUM mencoba create
                $existingPermission = Permission::where('name', $permissionName)
                                              ->where('guard_name', $guardName)
                                              ->first();

                if ($existingPermission) {
                    // Permission sudah ada, cek apakah perlu update
                    $needsUpdate = false;
                    
                    if ($existingPermission->tabel !== ($tabel ?: null)) {
                        try {
                            $existingPermission->tabel = $tabel ?: null;
                            $existingPermission->save();
                            $this->updatedCount++;
                        } catch (\Exception $e) {
                            $this->errors[] = [
                                'row' => $rowNumber,
                                'errors' => ['Gagal update permission: ' . $e->getMessage()]
                            ];
                            $this->errorCount++;
                        }
                    } else {
                        // Data sama, skip
                        $this->skippedCount++;
                    }
                } else {
                    // Permission belum ada, buat baru
                    try {
                        Permission::create([
                            'name' => $permissionName,
                            'tabel' => $tabel ?: null,
                            'guard_name' => $guardName
                        ]);
                        $this->successCount++;
                    } catch (\Exception $e) {
                        // Jika masih error (mungkin race condition), anggap sebagai skip
                        if (str_contains($e->getMessage(), 'already exists') || 
                            str_contains($e->getMessage(), 'Duplicate entry') || 
                            str_contains($e->getMessage(), 'UNIQUE constraint')) {
                            $this->skippedCount++;
                        } else {
                            $this->errors[] = [
                                'row' => $rowNumber,
                                'errors' => ['Gagal membuat permission: ' . $e->getMessage()]
                            ];
                            $this->errorCount++;
                        }
                    }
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