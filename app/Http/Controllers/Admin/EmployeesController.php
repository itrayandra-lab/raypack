<?php

namespace App\Http\Controllers\Admin;

use App\Models\Employee;
use App\Models\Companies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class EmployeesController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Employee::with('company')->select(['id', 'employee_id', 'name', 'divisi', 'company_code', 'phone', 'email']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('company_code', function ($row) {
                    return $row->company?->name . ' <small class="text-muted">(' . $row->company_code . ')</small>';
                })
                ->addColumn('action', function ($row) {
                    $editBtn = auth()->user()->hasPermissionTo('edit employee')
                        ? '<button class="btn btn-xs btn-primary edit-employee"
                                data-id="'.$row->id.'"
                                data-employee_id="'.$row->employee_id.'"
                                data-name="'.$row->name.'"
                                data-divisi="'.$row->divisi.'"
                                data-company_code="'.$row->company_code.'"
                                data-phone="'.$row->phone.'"
                                data-email="'.$row->email.'">
                                <i class="fa fa-edit"></i>
                           </button>'
                        : '';

                    $deleteBtn = auth()->user()->hasPermissionTo('delete employee')
                        ? '<form action="'.route('employee.destroy', $row->id).'" method="POST" class="delete-form d-inline">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger delete-employee">
                                    <i class="fa fa-trash"></i>
                                </button>
                           </form>'
                        : '';

                    return '<div class="action-buttons">'.$editBtn.' '.$deleteBtn.'</div>';
                })
                ->rawColumns(['company_code', 'action'])
                ->make(true);
        }

        return view('pages.admin.master_data.employee.index', [
            'page' => 'Karyawan',
            'companies' => Companies::orderBy('name')->get(['id', 'name', 'company_code'])
        ]);
    }

    public function autocompleteCompany(Request $request)
    {
        $term = strtoupper(trim($request->input('term')));
        $companies = Companies::where('name', 'LIKE', "%{$term}%")
            ->orWhere('company_code', 'LIKE', "%{$term}%")
            ->get()
            ->map(fn($c) => [
                'id' => $c->company_code,
                'value' => $c->company_code,
                'label' => $c->name . ' (' . $c->company_code . ')'
            ])
            ->toArray();

        return response()->json($companies);
    }

    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|string|max:50|unique:employees,employee_id',
            'name' => 'required|string|max:255',
            'divisi' => 'nullable|string|max:100',
            'company_code' => 'nullable|exists:companies,company_code',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
        ]);

        Employee::create([
            'employee_id' => strtoupper(trim($request->employee_id)),
            'name' => ucwords(trim($request->name)),
            'divisi' => $request->divisi ? ucwords(trim($request->divisi)) : null,
            'company_code' => $request->company_code ? strtoupper(trim($request->company_code)) : null,
            'phone' => $request->phone ? trim($request->phone) : null,
            'email' => $request->email ? strtolower(trim($request->email)) : null,
        ]);

        return response()->json(['success' => true, 'message' => 'Karyawan berhasil ditambahkan']);
    }

    public function edit($id)
    {
        $employee = Employee::findOrFail($id);
        return response()->json([
            'id' => $employee->id,
            'employee_id' => $employee->employee_id,
            'name' => $employee->name,
            'divisi' => $employee->divisi,
            'company_code' => $employee->company_code,
            'phone' => $employee->phone,
            'email' => $employee->email,
        ]);
    }

    public function update(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);

        $request->validate([
            'employee_id' => 'required|string|max:50|unique:employees,employee_id,' . $id,
            'name' => 'required|string|max:255',
            'divisi' => 'nullable|string|max:100',
            'company_code' => 'nullable|exists:companies,company_code',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
        ]);

        $employee->update([
            'employee_id' => strtoupper(trim($request->employee_id)),
            'name' => ucwords(trim($request->name)),
            'divisi' => $request->divisi ? ucwords(trim($request->divisi)) : null,
            'company_code' => $request->company_code ? strtoupper(trim($request->company_code)) : null,
            'phone' => $request->phone ? trim($request->phone) : null,
            'email' => $request->email ? strtolower(trim($request->email)) : null,
        ]);

        return response()->json(['success' => true, 'message' => 'Karyawan berhasil diperbarui']);
    }

    public function destroy($id)
    {
        $employee = Employee::findOrFail($id);
        $employee->delete();

        return response()->json(['success' => true, 'message' => 'Karyawan berhasil dihapus']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls|max:2048']);

        try {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $rows = $spreadsheet->getActiveSheet()->toArray();
            unset($rows[0]);

            $imported = 0;
            $skipped = 0;
            $errors = [];

            foreach ($rows as $index => $row) {
                $line = $index + 2;

                if (empty($row[0]) || empty($row[1])) {
                    $errors[] = "Baris $line: employee_id atau name kosong";
                    $skipped++;
                    continue;
                }

                $employeeId = strtoupper(trim($row[0]));
                $name = ucwords(trim($row[1]));
                $divisi = !empty($row[2]) ? ucwords(trim($row[2])) : null;
                $companyCode = !empty($row[3]) ? strtoupper(trim($row[3])) : null;
                $phone = !empty($row[4]) ? trim($row[4]) : null;
                $email = !empty($row[5]) ? strtolower(trim($row[5])) : null;

                if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Baris $line: email '$email' tidak valid";
                    $skipped++;
                    continue;
                }

                if ($phone && strlen($phone) > 20) {
                    $errors[] = "Baris $line: nomor HP terlalu panjang";
                    $skipped++;
                    continue;
                }

                if ($companyCode && !Companies::where('company_code', $companyCode)->exists()) {
                    $errors[] = "Baris $line: company_code '$companyCode' tidak ditemukan";
                    $skipped++;
                    continue;
                }

                if (Employee::where('employee_id', $employeeId)->exists()) {
                    $errors[] = "Baris $line: employee_id '$employeeId' sudah ada";
                    $skipped++;
                    continue;
                }

                Employee::create([
                    'employee_id' => $employeeId,
                    'name' => $name,
                    'divisi' => $divisi,
                    'company_code' => $companyCode,
                    'phone' => $phone,
                    'email' => $email,
                ]);

                $imported++;
            }

            $message = "Import selesai: {$imported} ditambahkan, {$skipped} dilewati.";
            if ($errors) {
                $message .= " Error: " . implode('; ', array_slice($errors, 0, 5));
                if (count($errors) > 5) $message .= " dan " . (count($errors) - 5) . " lainnya.";
            }

            return response()->json(['success' => true, 'message' => $message]);
        } catch (\Exception $e) {
            Log::error('Import employee error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Import gagal: ' . $e->getMessage()], 500);
        }
    }
}