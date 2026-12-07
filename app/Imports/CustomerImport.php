<?php

namespace App\Imports;

use App\Models\Customer;
use App\Models\User;
use App\Support\CustomerCodeRules;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

class CustomerImport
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
            $expectedHeaders = ['Nama Customer', 'Kode Customer', 'Alamat', 'No. Telepon', 'NIK Sales PIC'];
            
            if (count(array_intersect($expectedHeaders, $headers)) < 4) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            $users = User::whereHas('employee')->with('employee')->get();
            $usersByNik = $users->pluck('id', 'employee.employee_id')->toArray();
            // Kode dibuat dari nama, bukan dari kolom Kode Customer. Set ini dicek sebelum tiap insert.
            $takenCodes = array_fill_keys(Customer::pluck('code_cust')->all(), true);

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $salesNik = $data['NIK Sales PIC'] ?? '';

                $validator = Validator::make([
                    'nama_customer' => $data['Nama Customer'] ?? '',
                    'address' => $data['Alamat'] ?? '',
                    'phone' => $data['No. Telepon'] ?? '',
                    'sales_nik' => $salesNik
                ], [
                    'nama_customer' => 'required|string|max:255',
                    'address' => 'required|string',
                    'phone' => 'nullable|string|max:20',
                    'sales_nik' => 'required|string'
                ]);

                if ($validator->fails()) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => $validator->errors()->all()
                    ];
                    $this->errorCount++;
                    continue;
                }

                if (!isset($usersByNik[$salesNik])) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ["NIK Sales PIC '{$salesNik}' tidak ditemukan atau bukan karyawan"]
                    ];
                    $this->errorCount++;
                    continue;
                }

                $code = $this->nextCode($data['Nama Customer'], $takenCodes);
                if ($code === null) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ['Kode customer tidak bisa dibuat: semua kemungkinan kode dari nama ini sudah dipakai.']
                    ];
                    $this->errorCount++;
                    continue;
                }

                try {
                    Customer::create([
                        'nama_customer' => $data['Nama Customer'],
                        'code_cust' => $code,
                        'address' => $data['Alamat'],
                        'phone' => $data['No. Telepon'] ?? null,
                        'sales_pic_id' => $usersByNik[$salesNik]
                    ]);
                    $takenCodes[$code] = true;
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

    /** @param  array<string, bool>  $taken  kode yang sudah dipakai (kunci = kode) */
    private function nextCode(string $name, array $taken): ?string
    {
        foreach (CustomerCodeRules::candidates($name) as $code) {
            if (! isset($taken[$code])) {
                return $code;
            }
        }

        return null;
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