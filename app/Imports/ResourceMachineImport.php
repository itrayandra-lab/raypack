<?php

namespace App\Imports;

use App\Models\ResourceMachine;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class ResourceMachineImport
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
            $expectedHeaders = ['Nama Mesin', 'Kode Mesin', 'Tipe Proses', 'Kapasitas Max (Kg)', 'Status', 'Deskripsi', 'Maintenance Terakhir', 'Maintenance Berikutnya'];
            
            if (count(array_intersect($expectedHeaders, $headers)) < 5) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $validator = Validator::make([
                    'machine_name' => $data['Nama Mesin'] ?? '',
                    'code_mc' => $data['Kode Mesin'] ?? '',
                    'process_type' => $data['Tipe Proses'] ?? '',
                    'max_cap_kg' => $data['Kapasitas Max (Kg)'] ?? '',
                    'status' => $data['Status'] ?? '',
                    'description' => $data['Deskripsi'] ?? '',
                    'last_maintenance' => $data['Maintenance Terakhir'] ?? '',
                    'next_maintenance' => $data['Maintenance Berikutnya'] ?? ''
                ], [
                    'machine_name' => 'required|string|max:255',
                    'code_mc' => 'required|string|max:255|unique:m_resource_machine,code_mc',
                    'process_type' => 'required|in:Mixing,Filling,Packaging,Heating,Cooling,Homogenizing',
                    'max_cap_kg' => 'required|numeric|min:0',
                    'status' => 'required|in:Active,Maintenance,Inactive',
                    'description' => 'nullable|string',
                    'last_maintenance' => 'nullable|date',
                    'next_maintenance' => 'nullable|date'
                ]);

                if ($validator->fails()) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => $validator->errors()->all()
                    ];
                    $this->errorCount++;
                    continue;
                }

                $lastMaintenance = !empty($data['Maintenance Terakhir']) ? $data['Maintenance Terakhir'] : null;
                $nextMaintenance = !empty($data['Maintenance Berikutnya']) ? $data['Maintenance Berikutnya'] : null;

                if ($lastMaintenance && $nextMaintenance) {
                    if (strtotime($nextMaintenance) <= strtotime($lastMaintenance)) {
                        $this->errors[] = [
                            'row' => $rowNumber,
                            'errors' => ['Maintenance berikutnya harus setelah maintenance terakhir']
                        ];
                        $this->errorCount++;
                        continue;
                    }
                }

                try {
                    ResourceMachine::create([
                        'machine_name' => $data['Nama Mesin'],
                        'code_mc' => $data['Kode Mesin'],
                        'process_type' => $data['Tipe Proses'],
                        'max_cap_kg' => $data['Kapasitas Max (Kg)'],
                        'status' => $data['Status'],
                        'description' => $data['Deskripsi'] ?: null,
                        'last_maintenance' => $lastMaintenance,
                        'next_maintenance' => $nextMaintenance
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