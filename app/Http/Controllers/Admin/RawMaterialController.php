<?php

namespace App\Http\Controllers\Admin;

use App\Models\File;
use App\Models\MaterialMix;
use App\Models\RawMaterial;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\FunctionMaterial;
use function Illuminate\Log\log;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Yajra\DataTables\Facades\DataTables;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Illuminate\Support\Facades\File as FileSystem;

class RawMaterialController extends Controller
{

    private function getKeterangan(RawMaterial $material)
    {
        $mixes = MaterialMix::where('parent_material_id', $material->id)->get();

        if ($mixes->isEmpty()) {
            return '<span class="label label-success">Bahan Baku Murni</span>';
        }

        $list = $mixes->map(function ($mix) {
            return "-". $mix->childMaterial->name . ' (' . $mix->percentage . '%)';
        })->implode('<br>');

        return '<small>' . $list . '</small>';
    }

    
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = RawMaterial::select(['id', 'name', 'code', 'percentage', 'created_at']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('percentage', fn ($row) => $row->percentage . '%')
                ->addColumn('keterangan', function ($row) {
                    return $this->getKeterangan($row);
                })
                ->rawColumns(['keterangan', 'action'])
                ->addColumn('action', function ($row) {
                    $mixBtn = auth()->user()->hasPermissionTo('edit material')
                        ? '<a href="'.route('material.mix', $row->id).'" 
                            class="btn btn-xs btn-success mix-raw-material" 
                            title="Mix Formulasi">
                                <i class="fa fa-flask"></i>
                        </a>'
                        : '';

                    $editBtn = auth()->user()->hasPermissionTo('edit material')
                        ? '<a href="'.route('material.edit', $row->id).'" 
                                class="btn btn-xs btn-primary">
                                <i class="fa fa-edit"></i>
                        </a>'
                        : '';

                    $deleteBtn = auth()->user()->hasPermissionTo('delete material')
                        ? '<form action="'.route('material.destroy', $row->id).'" method="POST" class="delete-form d-inline">
                                '.csrf_field().method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger delete-raw-material">
                                    <i class="fa fa-trash"></i>
                                </button>
                        </form>'
                        : '';

                    return '<div class="action-buttons text-center">
                                '.$mixBtn.' '.$editBtn.' '.$deleteBtn.'
                            </div>';
                })
                ->make(true);
        }

        return view('pages.admin.master_data.raw_materials.index', ['page' => 'Material']);
    }

    public function create()
    {
        $functionMaterials = FunctionMaterial::orderBy('name')->get();
        return view('pages.admin.master_data.raw_materials.create', [
            'page' => 'Material',
            'functionMaterials' => $functionMaterials
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:20|unique:raw_materials,code',
            'percentage' => 'required|integer|min:1|max:100',
            'function_materials_id' => 'required|exists:function_materials,id',
            'cas_number' => 'nullable|string|max:255',
            'dosage_form' => 'nullable|string|max:255',
            'percentage_usage' => 'nullable|string|max:255',
            'security_statement' => 'nullable|string',
            'cir_file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:2048',
        ]);

        try {
            DB::beginTransaction();

            $code = $request->filled('code') ? strtoupper(trim($request->code)) : null;

            if (!$code) {
                $last = RawMaterial::orderByDesc('id')->first();
                $nextNumber = $last ? (int)substr($last->code, 1) + 1 : 1;
                $code = 'B' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            }

            $rawMaterial = RawMaterial::create([
                'name' => $request->name,
                'code' => $code,
                'percentage' => $request->percentage,
                'function_materials_id' => $request->function_materials_id,
                'cas_number' => $request->cas_number,
                'dosage_form' => $request->dosage_form,
                'percentage_usage' => $request->percentage_usage,
                'security_statement' => $request->security_statement,
            ]);

            if ($request->hasFile('cir_file')) {
                File::createFileRecord(
                    originalName: $request->file('cir_file')->getClientOriginalName(),
                    type: 'CES file',
                    uploadedFile: $request->file('cir_file'),
                    rawMaterialDetailId: null,
                    productNotificationRequestId: null,
                    rawMaterialId: $rawMaterial->id
                );
            }

            DB::commit();

            return redirect()->route('material.index')->with('success', "Bahan baku berhasil dibuat dengan kode $code");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error storing raw material: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan bahan baku: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $rawMaterial = RawMaterial::with('files')->findOrFail($id);
        $functionMaterials = FunctionMaterial::orderBy('name')->get();
        $cesFile = $rawMaterial->files->where('type', 'CIR file')->first();

        return view('pages.admin.master_data.raw_materials.edit', [
            'page' => 'Material',
            'rawMaterial' => $rawMaterial,
            'functionMaterials' => $functionMaterials,
            'cesFile' => $cesFile
        ]);
    }

    public function update(Request $request, $id)
    {
        $rawMaterial = RawMaterial::findOrFail($id);

        $request->validate([
            'name'               => 'required|string|max:255',
            'code'               => 'nullable|string|max:20|unique:raw_materials,code,' . $id,
            'percentage'         => 'required|integer|min:1|max:100',
            'function_materials_id' => 'required|exists:function_materials,id',
            'cas_number'         => 'nullable|string|max:255',
            'dosage_form'        => 'nullable|string|max:255',
            'percentage_usage'   => 'nullable|string|max:255',
            'security_statement' => 'nullable|string',
            'cir_file'           => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:2048',
        ]);

        try {
            DB::beginTransaction();

            $code = $request->filled('code') ? strtoupper(trim($request->code)) : null;
            if (!$code) {
                $last = RawMaterial::orderByDesc('id')->first();
                $nextNumber = $last ? (int)substr($last->code, 1) + 1 : 1;
                $code = 'B' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            }

            $rawMaterial->update([
                'name'               => $request->name,
                'code'               => $code,
                'percentage'         => $request->percentage,
                'function_materials_id' => $request->function_materials_id,
                'cas_number'         => $request->cas_number,
                'dosage_form'        => $request->dosage_form,
                'percentage_usage'   => $request->percentage_usage,
                'security_statement' => $request->security_statement,
            ]);

            if ($request->hasFile('cir_file')) {
                File::where('raw_material_id', $rawMaterial->id)
                    ->where('type', 'CIR file')
                    ->delete();

                $file = $request->file('cir_file');
                $path = $file->store('cir-files', 'public');
                $originalName = $file->getClientOriginalName();

                File::create([
                    'original_name'   => $originalName,
                    'type'            => 'CIR file',
                    'file_path'       => $path,
                    'raw_material_id' => $rawMaterial->id,
                ]);
            }

            DB::commit();

            return redirect()->route('material.index')
                ->with('success', 'Bahan baku berhasil diperbarui');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating raw material: ' . $e->getMessage());
            return redirect()->back()->withInput()
                ->with('error', 'Gagal memperbarui bahan baku: ' . $e->getMessage());
        }
    }


    public function mix($id)
    {
        $rawMaterial = RawMaterial::findOrFail($id);
        
        $mixMaterials = MaterialMix::where('parent_material_id', $id)
            ->with('childMaterial')
            ->get();

        $availableMaterials = RawMaterial::where('id', '!=', $id)
            ->orderBy('name')
            ->get();

        return view('pages.admin.master_data.raw_materials.mix', compact(
            'rawMaterial',
            'mixMaterials',
            'availableMaterials'
        ))->with('page', 'Material');
    }

    public function mixStore(Request $request, $id)
    {
        $request->validate([
            'mix.*.child_material_id' => 'required|exists:raw_materials,id',
            'mix.*.percentage'      => 'required|numeric|min:0|max:100',
        ]);

        MaterialMix::where('parent_material_id', $id)->delete();

        foreach ($request->mix as $item) {
            MaterialMix::create([
                'parent_material_id' => $id,
                'child_material_id'  => $item['child_material_id'],
                'percentage'         => $item['percentage'],
            ]);
        }

        return redirect()->back()->with('success', 'Formulasi mix berhasil disimpan!');
    }

    public function search(Request $request)
    {
        $query = RawMaterial::query();

        if ($request->has('exclude')) {
            $query->where('id', '!=', $request->exclude);
        }

        if ($request->has('id')) {
            $material = RawMaterial::find($request->id);
            return response()->json([
                'item' => $material ? [
                    'id' => $material->id,
                    'name' => $material->name,
                    'code' => $material->code
                ] : null
            ]);
        }

        if ($request->has('q')) {
            $search = $request->q;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                ->orWhere('code', 'LIKE', "%{$search}%");
            });
        }

        $perPage = 10;
        $page = $request->get('page', 1);
        $materials = $query->orderBy('name')->paginate($perPage);

        return response()->json([
            'items' => $materials->items(),
            'current_page' => $materials->currentPage(),
            'last_page' => $materials->lastPage(),
        ]);
    }
    
    
    public function destroy(Request $request, $id)
    {
        $rawMaterial = RawMaterial::findOrFail($id);
        $rawMaterial->delete();
        return response()->json([
            'success' => true,
            'message' => 'Bahan baku berhasil dihapus',
        ]);
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        $headers = [
            'No',
            'Name',
            'Code',
            'Percentage',
            'Function Material Name',
            'CAS Number',
            'Dosage Form',
            'Percentage Usage',
            'Security Statement',
            'CIR Files'
        ];

        $sheet->fromArray($headers, null, 'A1');

        $exampleData = [
            [1, 'Paracetamol', 'B001', 99.5, 'Active Pharmaceutical Ingredient', '103-90-2', 'Tablet', '50-65%', 'Aman digunakan sesuai dosis anjuran. Hindari penggunaan jangka panjang tanpa pengawasan dokter.', 'https://drive.google.com/file/d/xxx/view?usp=sharing'],
            [2, 'Microcrystalline Cellulose', 'B002', 100, 'Excipient', '9004-34-6', 'Tablet', '20-30%', 'Bahan pengisi inert, aman untuk konsumsi manusia.', ''],
            [3, 'Magnesium Stearate', 'B003', 98, 'Lubricant', '557-04-0', 'Capsule', '0.5-2%', 'Aman dalam batas penggunaan maksimal 2%.', '']
        ];

        $sheet->fromArray($exampleData, null, 'A2');

        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1e88e5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ];
        $sheet->getStyle('A1:J1')->applyFromArray($headerStyle);

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->getColumnDimension('I')->setWidth(50);
        $sheet->getColumnDimension('J')->setWidth(40);

        $sheet->freezePane('A2');

        $filename = 'Template_Import_Bahan_Baku.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:10240',
        ]);

        $errors = [];
        $successCount = 0;

        try {
            $uploadedFile = $request->file('file');
            $spreadsheet = IOFactory::load($uploadedFile->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray();

            unset($rows[0]); 

            DB::beginTransaction();

            foreach ($rows as $index => $row) {
                $excelRowIndex = $index + 2;

                if (empty(trim($row[1] ?? ''))) {
                    continue;
                }

                $name                 = trim($row[1] ?? '');
                $code                 = trim($row[2] ?? '');
                $percentage           = is_numeric($row[3]) ? (float)max(0.01, min(100, $row[3])) : 100.0;
                $functionMaterialName = strtoupper(trim($row[4] ?? ''));
                $casNumber            = trim($row[5] ?? '') ?: null;
                $dosageForm           = trim($row[6] ?? '') ?: null;
                $percentageUsage      = trim($row[7] ?? '') ?: null;
                $securityStatement    = trim($row[8] ?? '') ?: null;
                $cirFileLink          = trim($row[9] ?? '');

                if (empty($name) || empty($code) || empty($functionMaterialName)) {
                    $errors[] = "Baris $excelRowIndex: Kolom Name, Code, atau Function Material Name tidak boleh kosong.";
                    continue;
                }

                if (RawMaterial::where('code', $code)->exists()) {
                    $errors[] = "Baris $excelRowIndex: Kode '$code' sudah digunakan.";
                    continue;
                }

                $functionMaterial = FunctionMaterial::whereRaw('UPPER(name) = ?', [$functionMaterialName])->first();
                if (!$functionMaterial) {
                    $errors[] = "Baris $excelRowIndex: Function Material '" . ($row[4] ?? '') . "' tidak ditemukan.";
                    continue;
                }

                try {
                    $material = RawMaterial::create([
                        'name'               => $name,
                        'code'               => $code,
                        'percentage'         => $percentage,
                        'function_materials_id' => $functionMaterial->id,
                        'cas_number'         => $casNumber,
                        'dosage_form'        => $dosageForm,
                        'percentage_usage'   => $percentageUsage,
                        'security_statement' => $securityStatement,
                    ]);

                    if (!empty($cirFileLink) && filter_var($cirFileLink, FILTER_VALIDATE_URL)) {
                        $linkName = basename(parse_url($cirFileLink, PHP_URL_PATH));
                        if (empty($linkName) || $linkName === '/') {
                            $linkName = 'CIR_Link_' . $material->id;
                        }else {
                            $linkName = 'Link Cir File';
                        }

                        File::create([
                            'original_name'                  => $linkName,
                            'type'                           => 'CIR file',
                            'file_path'                      => $cirFileLink,
                            'raw_material_id'                => $material->id,
                            'raw_material_detail_id'         => null,
                            'product_notification_request_id' => null,
                            'is_link'                        => true,
                        ]);
                    }

                    $successCount++;

                } catch (\Exception $e) {
                    $errors[] = "Baris $excelRowIndex: Gagal menyimpan data. " . $e->getMessage();
                    Log::error("Import Raw Material error (row {$excelRowIndex}): " . $e->getMessage());
                }
            }

            if (!empty($errors)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Impor gagal. Tidak ada data yang disimpan.',
                    'errors'  => $errors
                ], 422);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Berhasil mengimpor {$successCount} bahan baku."
            ]);

        } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'File Excel tidak valid.'], 500);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Import Raw Material Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat import.'], 500);
        }
    }
}