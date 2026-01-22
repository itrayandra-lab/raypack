<?php

namespace App\Imports;

use App\Models\ProductCategory;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class ProductCategoryImport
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
            $expectedHeaders = ['Nama Kategori', 'Kode Kategori', 'Kategori BPOM', 'Deskripsi'];
            
            if (count(array_intersect($expectedHeaders, $headers)) < 2) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $validator = Validator::make([
                    'category_name' => $data['Nama Kategori'] ?? '',
                    'code_cat' => $data['Kode Kategori'] ?? '',
                    'bpom_category' => $data['Kategori BPOM'] ?? '',
                    'description' => $data['Deskripsi'] ?? ''
                ], [
                    'category_name' => 'required|string|max:255',
                    'code_cat' => 'required|string|max:255|unique:m_product_category,code_cat',
                    'bpom_category' => 'nullable|string|max:255',
                    'description' => 'nullable|string'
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
                    ProductCategory::create([
                        'category_name' => $data['Nama Kategori'],
                        'parent_id' => null,
                        'code_cat' => strtoupper($data['Kode Kategori']),
                        'bpom_category' => $data['Kategori BPOM'] ?: null,
                        'description' => $data['Deskripsi'] ?: null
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