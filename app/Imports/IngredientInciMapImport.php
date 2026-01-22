<?php

namespace App\Imports;

use App\Models\IngredientInciMap;
use App\Models\IngredientMaster;
use App\Models\Supplier;
use App\Models\IngredientFunction;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class IngredientInciMapImport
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
            $expectedHeaders = ['Nama Bahan', 'Supplier', 'INCI Name', 'Persentase Breakdown', 'Fungsi'];
            
            if (count(array_intersect($expectedHeaders, $headers)) < 4) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            $ingredients = IngredientMaster::pluck('id', 'name')->toArray();
            $suppliers = Supplier::pluck('id', 'supplier_name')->toArray();
            $functions = IngredientFunction::pluck('id', 'function_name')->toArray();

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $validator = Validator::make([
                    'ingredient_name' => $data['Nama Bahan'] ?? '',
                    'supplier_name' => $data['Supplier'] ?? '',
                    'inci_name' => $data['INCI Name'] ?? '',
                    'percentage_breakdown' => $data['Persentase Breakdown'] ?? '',
                    'function_name' => $data['Fungsi'] ?? ''
                ], [
                    'ingredient_name' => 'required|string',
                    'supplier_name' => 'required|string',
                    'inci_name' => 'required|string|max:255',
                    'percentage_breakdown' => 'required|numeric|min:0|max:100',
                    'function_name' => 'required|string'
                ]);

                if ($validator->fails()) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => $validator->errors()->all()
                    ];
                    $this->errorCount++;
                    continue;
                }

                $ingredientName = $data['Nama Bahan'];
                $supplierName = $data['Supplier'];
                $functionName = $data['Fungsi'];

                if (!isset($ingredients[$ingredientName])) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ["Bahan '{$ingredientName}' tidak ditemukan dalam sistem"]
                    ];
                    $this->errorCount++;
                    continue;
                }

                if (!isset($suppliers[$supplierName])) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ["Supplier '{$supplierName}' tidak ditemukan dalam sistem"]
                    ];
                    $this->errorCount++;
                    continue;
                }

                if (!isset($functions[$functionName])) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ["Fungsi '{$functionName}' tidak ditemukan dalam sistem"]
                    ];
                    $this->errorCount++;
                    continue;
                }

                $ingredientId = $ingredients[$ingredientName];
                $supplierId = $suppliers[$supplierName];
                $functionId = $functions[$functionName];

                $exists = IngredientInciMap::where('ingredient_master_id', $ingredientId)
                    ->where('supplier_id', $supplierId)
                    ->where('inci_name', $data['INCI Name'])
                    ->exists();

                if ($exists) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ['Kombinasi bahan, supplier, dan INCI name sudah ada dalam sistem']
                    ];
                    $this->errorCount++;
                    continue;
                }

                try {
                    IngredientInciMap::create([
                        'ingredient_master_id' => $ingredientId,
                        'supplier_id' => $supplierId,
                        'inci_name' => $data['INCI Name'],
                        'percentage_breakdown' => $data['Persentase Breakdown'],
                        'function_id' => $functionId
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