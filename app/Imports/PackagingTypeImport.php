<?php

namespace App\Imports;

use App\Models\PackagingType;
use App\Models\Material;
use App\Models\Uom;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class PackagingTypeImport
{
    protected $errors = [];
    protected $successCount = 0;
    protected $errorCount = 0;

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
            $expectedHeaders = ['Nama Kemasan', 'Material', 'Nilai Kapasitas', 'Satuan', 'Kapasitas Lama', 'Tipe'];
            
            if (count(array_intersect($expectedHeaders, $headers)) < 4) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $materialName = trim($data['Material'] ?? '');
                $uomName = trim($data['Satuan'] ?? '');
                
                $material = null;
                $uom = null;
                
                if (!empty($materialName)) {
                    $material = Material::where('name', $materialName)->first();
                    if (!$material) {
                        $this->errors[] = [
                            'row' => $rowNumber,
                            'errors' => ["Material '{$materialName}' tidak ditemukan dalam database"]
                        ];
                        $this->errorCount++;
                        continue;
                    }
                }
                
                if (!empty($uomName)) {
                    $uom = Uom::where('name', $uomName)->first();
                    if (!$uom) {
                        $this->errors[] = [
                            'row' => $rowNumber,
                            'errors' => ["Satuan '{$uomName}' tidak ditemukan dalam database"]
                        ];
                        $this->errorCount++;
                        continue;
                    }
                }

                $validator = Validator::make([
                    'package_name' => $data['Nama Kemasan'] ?? '',
                    'material_id' => $material ? $material->id : null,
                    'capacity_value' => $data['Nilai Kapasitas'] ?? '',
                    'uom_id' => $uom ? $uom->id : null,
                    'capacity' => $data['Kapasitas Lama'] ?? '',
                    'type' => $data['Tipe'] ?? ''
                ], [
                    'package_name' => 'required|string|max:255',
                    'material_id' => 'required|exists:m_material,id',
                    'capacity_value' => 'nullable|numeric|min:0',
                    'uom_id' => 'nullable|exists:m_uom,id',
                    'capacity' => 'nullable|string|max:255',
                    'type' => 'required|in:Primary,Secondary'
                ]);

                if ($validator->fails()) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => $validator->errors()->all()
                    ];
                    $this->errorCount++;
                    continue;
                }

                try {
                    PackagingType::create([
                        'package_name' => $data['Nama Kemasan'],
                        'material_id' => $material->id,
                        'material' => $material->name,
                        'capacity_value' => !empty($data['Nilai Kapasitas']) ? $data['Nilai Kapasitas'] : null,
                        'uom_id' => $uom ? $uom->id : null,
                        'capacity' => $data['Kapasitas Lama'] ?: null,
                        'type' => $data['Tipe']
                    ]);

                    $this->successCount++;
                } catch (\Exception $e) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ['Gagal menyimpan data: ' . $e->getMessage()]
                    ];
                    $this->errorCount++;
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

    public function hasErrors()
    {
        return count($this->errors) > 0;
    }
}