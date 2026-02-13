<?php

namespace App\Imports;

use App\Models\Supplier;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class SupplierImport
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
            $expectedHeaders = ['Prefix', 'Nama Supplier', 'Kode Supplier', 'Tipe Supplier', 'Alamat', 'Telepon', 'Email', 'Contact Person', 'Status'];

            if (count(array_intersect($expectedHeaders, $headers)) < 5) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            $typeMapping = \App\Models\MasterData\Attribute::whereHas('group', function ($q) {
                $q->where('code', 'TYP_SUPPLIER');
            })->pluck('id', 'name')->toArray();

            $validTypes = implode(',', array_keys($typeMapping));

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $validator = Validator::make([
                    'prefix' => $data['Prefix'] ?? '',
                    'supplier_name' => $data['Nama Supplier'] ?? '',
                    'supplier_code' => $data['Kode Supplier'] ?? '',
                    'supplier_type' => $data['Tipe Supplier'] ?? '',
                    'address' => $data['Alamat'] ?? '',
                    'phone' => $data['Telepon'] ?? '',
                    'email' => $data['Email'] ?? '',
                    'contact_person' => $data['Contact Person'] ?? '',
                    'status' => $data['Status'] ?? ''
                ], [
                    'prefix' => 'nullable|string|max:255',
                    'supplier_name' => 'required|string|max:255',
                    'supplier_code' => 'required|string|max:255|unique:m_supplier,supplier_code',
                    'supplier_type' => 'required|in:' . $validTypes,
                    'address' => 'required|string',
                    'phone' => 'nullable|string|max:255',
                    'email' => 'nullable|email|max:255',
                    'contact_person' => 'nullable|string|max:255',
                    'status' => 'required|in:Active,Inactive'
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
                    $typeName = $data['Tipe Supplier'];
                    $supplierTypeId = $typeMapping[$typeName] ?? null;

                    Supplier::create([
                        'prefix' => $data['Prefix'] ?: null,
                        'supplier_name' => $data['Nama Supplier'],
                        'supplier_code' => $data['Kode Supplier'],
                        'supplier_type_id' => $supplierTypeId,
                        'address' => $data['Alamat'],
                        'phone' => $data['Telepon'] ?: null,
                        'email' => $data['Email'] ?: null,
                        'contact_person' => $data['Contact Person'] ?: null,
                        'status' => $data['Status']
                    ]);

                    $this->successCount++;
                }
                catch (\Exception $e) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ['Gagal menyimpan data: ' . $e->getMessage()]
                    ];
                    $this->errorCount++;
                }
            }

            return true;
        }
        catch (\Exception $e) {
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