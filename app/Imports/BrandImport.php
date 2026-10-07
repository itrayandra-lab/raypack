<?php

namespace App\Imports;

use App\Models\Brand;
use App\Models\Customer;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class BrandImport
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
            $expectedHeaders = ['Kode Customer', 'Nama Brand', 'Kode Brand', 'Nomor HAKI'];
            
            if (count(array_intersect($expectedHeaders, $headers)) < 3) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            $customers = Customer::pluck('id', 'code_cust')->toArray();

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $customerCode = $data['Kode Customer'] ?? '';

                $validator = Validator::make([
                    'customer_code' => $customerCode,
                    'brand_name' => $data['Nama Brand'] ?? '',
                    'brand_code' => $data['Kode Brand'] ?? '',
                    'haki_number' => $data['Nomor HAKI'] ?? ''
                ], [
                    'customer_code' => 'required|string',
                    'brand_name' => 'required|string|max:255',
                    'brand_code' => 'required|string|max:255|unique:m_brand,brand_code',
                    'haki_number' => 'nullable|string|max:255'
                ]);

                if ($validator->fails()) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => $validator->errors()->all()
                    ];
                    $this->errorCount++;
                    continue;
                }

                if (!isset($customers[$customerCode])) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ["Kode customer '{$customerCode}' tidak ditemukan"]
                    ];
                    $this->errorCount++;
                    continue;
                }

                try {
                    Brand::create([
                        'customer_id' => $customers[$customerCode],
                        'brand_name' => mb_strtoupper(trim($data['Nama Brand'] ?? ''), 'UTF-8'),
                        'brand_code' => mb_strtoupper(trim($data['Kode Brand'] ?? ''), 'UTF-8'),
                        'haki_number' => $data['Nomor HAKI'] ?: null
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