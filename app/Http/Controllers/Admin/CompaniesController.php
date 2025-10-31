<?php

namespace App\Http\Controllers\Admin;

use App\Models\Companies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class CompaniesController extends Controller
{
    /** List Companies */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Companies::select(['id', 'name', 'company_code']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $editBtn = auth()->user()->hasPermissionTo('edit companies')
                        ? '<button class="btn btn-xs btn-primary edit-companies"
                                data-id="'.$row->id.'"
                                data-name="'.$row->name.'"
                                data-company_code="'.$row->company_code.'">
                                <i class="fa fa-edit"></i>
                           </button>'
                        : '';

                    $deleteBtn = auth()->user()->hasPermissionTo('delete companies')
                        ? '<form action="'.route('companies.destroy', $row->id).'" method="POST" class="delete-form d-inline">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger delete-company">
                                    <i class="fa fa-trash"></i>
                                </button>
                           </form>'
                        : '';

                    return '<div class="action-buttons">'.$editBtn.' '.$deleteBtn.'</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.master_data.company.index', ['page' => 'Perusahaan']);
    }

    /** Autocomplete for name (duplicate check) */
    public function autocomplete(Request $request)
    {
        $term = strtoupper(trim(preg_replace('/\s+/', ' ', $request->input('term'))));
        $companies = Companies::where('name', 'LIKE', "%{$term}%")
            ->orWhere('company_code', 'LIKE', "%{$term}%")
            ->get()
            ->map(fn($company) => [
                'label' => $company->name . ' (' . $company->company_code . ')',
                'value' => $company->name,
                'company_code' => $company->company_code
            ])
            ->toArray();

        return response()->json($companies);
    }

    /** Store new Company */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:companies,name',
            'company_code' => 'required|string|max:50|unique:companies,company_code',
        ]);

        Companies::create([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'company_code' => strtoupper(trim($request->company_code)),
        ]);

        return response()->json(['success' => true, 'message' => 'Perusahaan berhasil ditambahkan']);
    }

    /** Return single Company for edit modal */
    public function edit($id)
    {
        $company = Companies::findOrFail($id);
        return response()->json([
            'id' => $company->id,
            'name' => $company->name,
            'company_code' => $company->company_code,
        ]);
    }

    /** Update Company */
    public function update(Request $request, $id)
    {
        $company = Companies::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:companies,name,' . $id,
            'company_code' => 'required|string|max:50|unique:companies,company_code,' . $id,
        ]);

        $company->update([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'company_code' => strtoupper(trim($request->company_code)),
        ]);

        return response()->json(['success' => true, 'message' => 'Perusahaan berhasil diperbarui']);
    }

    /** Delete Company */
    public function destroy($id)
    {
        $company = Companies::findOrFail($id);
        $company->delete();

        return response()->json(['success' => true, 'message' => 'Perusahaan berhasil dihapus']);
    }

    /** Import from Excel */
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

            foreach ($rows as $index => $row) {
                if (empty($row[0]) || empty($row[1])) {
                    $skipped++;
                    continue;
                }

                $name = strtoupper(trim(preg_replace('/\s+/', ' ', $row[0])));
                $companyCode = strtoupper(trim($row[1]));

                if (Companies::where('name', $name)->orWhere('company_code', $companyCode)->exists()) {
                    $skipped++;
                    continue;
                }

                Companies::create([
                    'name' => $name,
                    'company_code' => $companyCode,
                ]);

                $imported++;
            }

            $message = "Import selesai: {$imported} data ditambahkan, {$skipped} dilewati (duplikat atau kosong).";
            return response()->json(['success' => true, 'message' => $message]);
        } catch (\Exception $e) {
            Log::error('Import company error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Import gagal: ' . $e->getMessage()], 500);
        }
    }
}