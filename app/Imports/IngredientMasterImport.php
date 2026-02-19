<?php

namespace App\Imports;

use App\Models\IngredientMaster;
use App\Models\IngredientFunction;
use App\Models\IngredientInciMap;
use App\Models\Supplier;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class IngredientMasterImport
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
            $expectedHeaders = ['Nama Bahan', 'CAS Number', 'Persentase Penggunaan', 'Bentuk Sediaan', 'Kode Fungsi', 'INCI Names', 'Pernyataan Keamanan'];
            
            if (count(array_intersect($expectedHeaders, $headers)) < 3) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            $functions = IngredientFunction::pluck('id', 'function_code')->toArray();

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $functionCodes = $data['Kode Fungsi'] ?? '';
                $functionCodesArray = array_filter(array_map('trim', explode(',', $functionCodes)));

                $inciNames = $data['INCI Names'] ?? '';
                $inciNamesArray = array_filter(array_map('trim', explode(',', $inciNames)));

                $validator = Validator::make([
                    'name' => $data['Nama Bahan'] ?? '',
                    'cas_number' => $data['CAS Number'] ?? '',
                    'usage_percentage' => $data['Persentase Penggunaan'] ?? '',
                    'dosage_form' => $data['Bentuk Sediaan'] ?? '',
                    'function_codes' => $functionCodes,
                    'inci_names' => $inciNames,
                    'security_statement' => $data['Pernyataan Keamanan'] ?? ''
                ], [
                    'name' => 'required|string|max:255',
                    'cas_number' => 'nullable|string|max:255',
                    'usage_percentage' => 'nullable|string|max:255',
                    'dosage_form' => 'nullable|string|max:255',
                    'function_codes' => 'nullable|string',
                    'inci_names' => 'nullable|string',
                    'security_statement' => 'nullable|string'
                ]);

                if ($validator->fails()) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => $validator->errors()->all()
                    ];
                    $this->errorCount++;
                    continue;
                }

                $validFunctionIds = [];
                foreach ($functionCodesArray as $code) {
                    $upperCode = strtoupper($code);
                    if (isset($functions[$upperCode])) {
                        $validFunctionIds[] = $functions[$upperCode];
                    } else {
                        $this->errors[] = [
                            'row' => $rowNumber,
                            'errors' => ["Kode fungsi '{$code}' tidak ditemukan"]
                        ];
                        $this->errorCount++;
                        continue 2;
                    }
                }

                // Fungsi sekarang optional, jadi tidak perlu validasi minimal satu fungsi
                // if (empty($validFunctionIds)) {
                //     $this->errors[] = [
                //         'row' => $rowNumber,
                //         'errors' => ['Minimal satu kode fungsi harus valid']
                //     ];
                //     $this->errorCount++;
                //     continue;
                // }

                try {
                    $ingredient = IngredientMaster::create([
                        'name' => $data['Nama Bahan'],
                        'cas_number' => $data['CAS Number'] ?: null,
                        'usage_percentage' => $data['Persentase Penggunaan'] ?: null,
                        'dosage_form' => $data['Bentuk Sediaan'] ?: null,
                        'security_statement' => $data['Pernyataan Keamanan'] ?: null
                    ]);

                    // Sync functions only if there are valid function IDs
                    if (!empty($validFunctionIds)) {
                        $ingredient->functions()->sync($validFunctionIds);
                    }

                    // Create basic INCI mappings if INCI names are provided
                    if (!empty($inciNamesArray)) {
                        $defaultSupplier = Supplier::first(); // Get first supplier as default
                        if ($defaultSupplier && !empty($validFunctionIds)) {
                            foreach ($inciNamesArray as $inciName) {
                                // Create INCI mapping with first function as default
                                IngredientInciMap::create([
                                    'ingredient_master_id' => $ingredient->id,
                                    'supplier_id' => $defaultSupplier->id,
                                    'inci_name' => trim($inciName),
                                    'percentage_breakdown' => 100.00, // Default percentage
                                    'function_id' => $validFunctionIds[0] // Use first function as default
                                ]);
                            }
                        }
                    }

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