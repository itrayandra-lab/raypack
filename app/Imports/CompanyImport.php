<?php

namespace App\Imports;

use App\Models\Company;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class CompanyImport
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
            $expectedHeaders = ['Nama Perusahaan', 'Kode Perusahaan', 'Alamat Lengkap', 'NPWP', 'Telepon', 'Email'];
            
            if (count(array_intersect($expectedHeaders, $headers)) < 3) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $validator = Validator::make([
                    'nama' => $data['Nama Perusahaan'] ?? '',
                    'code' => $data['Kode Perusahaan'] ?? '',
                    'address' => $data['Alamat Lengkap'] ?? '',
                    'npwp' => $data['NPWP'] ?? null,
                    'phone' => $data['Telepon'] ?? null,
                    'email' => $data['Email'] ?? null
                ], [
                    'nama' => 'required|string|max:255',
                    'code' => 'required|string|max:10|unique:m_company,code',
                    'address' => 'required|string',
                    'npwp' => 'nullable|string|max:20',
                    'phone' => 'nullable|string|max:20',
                    'email' => 'nullable|email|max:255'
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
                    Company::create([
                        'nama' => $data['Nama Perusahaan'],
                        'code' => strtoupper($data['Kode Perusahaan']),
                        'address' => $data['Alamat Lengkap'],
                        'npwp' => $data['NPWP'] ?: null,
                        'phone' => $data['Telepon'] ?: null,
                        'email' => $data['Email'] ?: null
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