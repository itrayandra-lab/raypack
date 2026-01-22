<?php

namespace App\Imports;

use App\Models\IngredientFunction;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class IngredientFunctionImport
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
            $expectedHeaders = ['Nama Fungsi', 'Kode Fungsi', 'Deskripsi'];
            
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
                    'function_name' => $data['Nama Fungsi'] ?? '',
                    'function_code' => $data['Kode Fungsi'] ?? '',
                    'description' => $data['Deskripsi'] ?? ''
                ], [
                    'function_name' => 'required|string|max:255',
                    'function_code' => 'required|string|max:255|unique:m_ingredient_function,function_code',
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
                    IngredientFunction::create([
                        'function_name' => $data['Nama Fungsi'],
                        'function_code' => strtoupper($data['Kode Fungsi']),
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