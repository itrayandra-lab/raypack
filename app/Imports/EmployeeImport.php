<?php

namespace App\Imports;

use App\Models\Employee;
use App\Models\Division;
use App\Models\Company;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;
use Carbon\Carbon;

class EmployeeImport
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
            $expectedHeaders = ['Sapaan', 'NIK', 'Nama Lengkap', 'Kode Divisi', 'Kode Perusahaan', 'Email', 'Telepon', 'Tanggal Bergabung', 'Status'];
            
            if (count(array_intersect($expectedHeaders, $headers)) < 6) {
                throw new \Exception('Format header tidak sesuai. Pastikan menggunakan template yang benar.');
            }

            $divisions = Division::pluck('id', 'code_div')->toArray();
            $companies = Company::pluck('id', 'code')->toArray();

            foreach ($rows as $index => $row) {
                if (empty(array_filter($row))) {
                    continue;
                }

                $rowNumber = $index + 2;
                $data = array_combine($headers, $row);

                $divisionCode = $data['Kode Divisi'] ?? '';
                $companyCode = $data['Kode Perusahaan'] ?? '';
                $joinDate = $data['Tanggal Bergabung'] ?? '';

                if ($joinDate && is_numeric($joinDate)) {
                    $joinDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($joinDate)->format('Y-m-d');
                } elseif ($joinDate) {
                    try {
                        $joinDate = Carbon::parse($joinDate)->format('Y-m-d');
                    } catch (\Exception $e) {
                        $joinDate = null;
                    }
                } else {
                    $joinDate = null;
                }

                $validator = Validator::make([
                    'salutation' => $data['Sapaan'] ?? '',
                    'employee_id' => $data['NIK'] ?? '',
                    'name' => $data['Nama Lengkap'] ?? '',
                    'division_code' => $divisionCode,
                    'company_code' => $companyCode,
                    'email' => $data['Email'] ?? '',
                    'phone' => $data['Telepon'] ?? '',
                    'join_date' => $joinDate,
                    'status' => $data['Status'] ?? 'Active'
                ], [
                    'employee_id' => 'required|string|max:255|unique:m_employee,employee_id',
                    'name' => 'required|string|max:255',
                    'division_code' => 'required|string',
                    'company_code' => 'required|string',
                    'email' => 'nullable|email|max:255',
                    'phone' => 'nullable|string|max:20',
                    'join_date' => 'nullable|date',
                    'status' => 'required|in:Active,Resigned,Terminated',
                    'salutation' => 'nullable|in:Bpk.,Ibu,Kak,Mas,Mbak'
                ]);

                if ($validator->fails()) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => $validator->errors()->all()
                    ];
                    $this->errorCount++;
                    continue;
                }

                if (!isset($divisions[$divisionCode])) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ["Kode divisi '{$divisionCode}' tidak ditemukan"]
                    ];
                    $this->errorCount++;
                    continue;
                }

                if (!isset($companies[$companyCode])) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => ["Kode perusahaan '{$companyCode}' tidak ditemukan"]
                    ];
                    $this->errorCount++;
                    continue;
                }

                try {
                    Employee::create([
                        'salutation' => $data['Sapaan'] ?: null,
                        'employee_id' => $data['NIK'],
                        'name' => $data['Nama Lengkap'],
                        'division_id' => $divisions[$divisionCode],
                        'company_id' => $companies[$companyCode],
                        'email' => $data['Email'] ?: null,
                        'phone' => $data['Telepon'] ?: null,
                        'join_date' => $joinDate,
                        'status' => $data['Status'] ?: 'Active'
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