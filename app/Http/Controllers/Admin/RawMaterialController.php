<?php

namespace App\Http\Controllers\Admin;

use App\Models\File;
use App\Models\MaterialMix;
use App\Models\RawMaterial;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\FunctionMaterial;
use function Illuminate\Log\log;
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
            'percentage' => 'required|integer|min:1|max:100',
            'function_materials_id' => 'required|exists:function_materials,id',
            'cas_number' => 'nullable|string|max:255',
            'dosage_form' => 'nullable|string|max:255',
            'percentage_usage' => 'nullable|string|max:255',
            'ces_file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:2048',
        ]);

        try {
            DB::beginTransaction();

            $last = RawMaterial::orderByDesc('id')->first();
            $nextNumber = $last ? (int)substr($last->code, 1) + 1 : 1;
            $code = 'B' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

            $rawMaterial = RawMaterial::create([
                'name' => $request->name,
                'code' => $code,
                'percentage' => $request->percentage,
                'function_materials_id' => $request->function_materials_id,
                'cas_number' => $request->cas_number,
                'dosage_form' => $request->dosage_form,
                'percentage_usage' => $request->percentage_usage,
            ]);

            if ($request->hasFile('ces_file')) {
                File::createFileRecord(
                    originalName: $request->file('ces_file')->getClientOriginalName(),
                    type: 'CES file',
                    uploadedFile: $request->file('ces_file'),
                    rawMaterialDetailId: null,
                    productNotificationRequestId: null,
                    rawMaterialId: $rawMaterial->id
                );
            }

            DB::commit();

            return redirect()->route('material.index')->with('success', "Bahan baku berhasil dibuat dengan kode $code");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error storing raw material: ' . (string) $e);
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan bahan baku: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $rawMaterial = RawMaterial::with('files')->findOrFail($id);
        $functionMaterials = FunctionMaterial::orderBy('name')->get();
        $cesFile = $rawMaterial->files->where('type', 'CES file')->first();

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
            'name' => 'required|string|max:255',
            'percentage' => 'required|integer|min:1|max:100',
            'function_materials_id' => 'required|exists:function_materials,id',
            'cas_number' => 'nullable|string|max:255',
            'dosage_form' => 'nullable|string|max:255',
            'percentage_usage' => 'nullable|string|max:255',
            'ces_file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:2048',
        ]);

        try {
            DB::beginTransaction();

            $rawMaterial->update([
                'name' => $request->name,
                'percentage' => $request->percentage,
                'function_materials_id' => $request->function_materials_id,
                'cas_number' => $request->cas_number,
                'dosage_form' => $request->dosage_form,
                'percentage_usage' => $request->percentage_usage,
            ]);

            if ($request->hasFile('ces_file')) {
                $existingFile = File::where('raw_material_id', $rawMaterial->id)
                                    ->where('type', 'CES file')
                                    ->first();
                if ($existingFile) {
                    $existingFile->delete();
                }

                File::createFileRecord(
                    originalName: $request->file('ces_file')->getClientOriginalName(),
                    type: 'CES file',
                    uploadedFile: $request->file('ces_file'),
                    rawMaterialDetailId: null,
                    productNotificationRequestId: null,
                    rawMaterialId: $rawMaterial->id
                );
            }

            DB::commit();

            return redirect()->route('material.index')->with('success', 'Bahan baku berhasil diperbarui');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating raw material: ' . (string) $e);
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui bahan baku: ' . $e->getMessage());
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
            'CAS Files (Google Drive Link)'
        ];

        $sheet->fromArray($headers, null, 'A1');

        $exampleData = [
            [1, 'Paracetamol', 'B001', 99.5, 'Active Pharmaceutical Ingredient', '103-90-2', 'Tablet', '50-65%', 'https://drive.google.com/file/d/xxx/view?usp=sharing'],
            [2, 'Microcrystalline Cellulose', 'B002', 100, 'Excipient', '9004-34-6', 'Tablet', '20-30%', ''],
            [3, 'Magnesium Stearate', 'B003', 98, 'Lubricant', '557-04-0', 'Capsule', '0.5-2%', '']
        ];

        $sheet->fromArray($exampleData, null, 'A2');

        // Styling header
        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1e88e5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ];
        $sheet->getStyle('A1:I1')->applyFromArray($headerStyle);

        // Auto size kolom
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Freeze header
        $sheet->freezePane('A2');

        // Nama file
        $filename = 'Template_Import_Bahan_Baku.xlsx';

        // Output ke browser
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
            'file' => 'required|mimes:xlsx,xls',
        ]);

        $errors       = [];
        $successCount = 0;

        try {
            $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
            $rows        = $spreadsheet->getActiveSheet()->toArray();

            // Hapus header
            unset($rows[0]);

            DB::beginTransaction();

            foreach ($rows as $index => $row) {
                // Skip baris kosong (berdasarkan kolom Name)
                if (empty(trim($row[1] ?? ''))) {
                    continue;
                }

                $name                 = trim($row[1] ?? '');
                $code                 = trim($row[2] ?? '');
                $percentage           = is_numeric($row[3]) ? (float)$row[3] : 100;
                $functionMaterialName = strtoupper(trim($row[4] ?? ''));
                $casNumber            = trim($row[5] ?? '') ?: null;
                $dosageForm           = trim($row[6] ?? '') ?: null;
                $percentageUsage      = trim($row[7] ?? '') ?: null;
                $gdriveLink           = trim($row[8] ?? '');

                // Validasi kode duplikat
                if (RawMaterial::where('code', $code)->exists()) {
                    $errors[] = "Baris " . ($index + 2) . ": Kode '$code' sudah digunakan.";
                    continue;
                }

                // Cari Function Material berdasarkan nama (case-insensitive)
                $functionMaterial = FunctionMaterial::whereRaw('UPPER(name) = ?', [$functionMaterialName])->first();
                if (!$functionMaterial) {
                    $errors[] = "Baris " . ($index + 2) . ": Function Material '" . ($row[4] ?? '') . "' tidak ditemukan.";
                    continue;
                }

                // Buat Raw Material
                $material = RawMaterial::create([
                    'name'                 => $name,
                    'code'                 => $code,
                    'percentage'           => max(0.01, min(100, $percentage)),
                    'function_materials_id'=> $functionMaterial->id,
                    'cas_number'           => $casNumber,
                    'dosage_form'          => $dosageForm,
                    'percentage_usage'     => $percentageUsage,
                ]);

                // Proses file CES dari Google Drive (jika ada link)
                if (!empty($gdriveLink) && filter_var($gdriveLink, FILTER_VALIDATE_URL)) {
                    try {
                        $fileId = $this->extractGoogleDriveFileId($gdriveLink);
                        if (!$fileId) {
                            $errors[] = "Baris " . ($index + 2) . ": Link Google Drive tidak valid.";
                            continue;
                        }

                        $downloadUrl = "https://drive.google.com/uc?export=download&id={$fileId}";
                        $response    = Http::timeout(90)->get($downloadUrl);

                        if (!$response->successful()) {
                            $errors[] = "Baris " . ($index + 2) . ": Gagal mengunduh file dari Google Drive.";
                            continue;
                        }

                        // Simpan ke temporary file supaya bisa dipakai oleh File::createFileRecord
                        $tempPath = tempnam(sys_get_temp_dir(), 'gdrive_');
                        file_put_contents($tempPath, $response->body());

                        $originalName = $this->getFilenameFromGDriveLink($gdriveLink)
                            ?? pathinfo($gdriveLink, PATHINFO_BASENAME)
                            ?? 'CES_File_'.$material->id.'.pdf';

                        // Buat UploadedFile sementara
                        $uploadedFile = new \Illuminate\Http\UploadedFile(
                            $tempPath,
                            $originalName,
                            $response->header('Content-Type') ?? 'application/octet-stream',
                            null,
                            true // mark as test (supaya tidak error di testing)
                        );

                        // Simpan menggunakan helper yang sudah ada
                        File::createFileRecord(
                            originalName: $uploadedFile->getClientOriginalName(),
                            type: 'CES file',
                            uploadedFile: $uploadedFile,
                            rawMaterialDetailId: null,
                            productNotificationRequestId: null,
                            rawMaterialId: $material->id
                        );

                        // Hapus file temp setelah selesai
                        @unlink($tempPath);

                    } catch (\Exception $e) {
                        $errors[] = "Baris " . ($index + 2) . ": Gagal menyimpan file CES.";
                        Log::warning("Import CES error (material {$material->id}): " . $e->getMessage());
                    }
                }

                $successCount++;
            }

            if (!empty($errors)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Beberapa baris gagal diimpor.',
                    'errors'  => $errors
                ], 422);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Berhasil mengimpor {$successCount} bahan baku."
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Import Raw Material Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    // Helper extract Google Drive ID
    private function extractGoogleDriveFileId($url)
    {
        preg_match('/\/d\/([a-zA-Z0-9_-]+)|id=([a-zA-Z0-9_-]+)/', $url, $matches);
        return $matches[1] ?? $matches[2] ?? null;
    }

    // Helper ambil nama file (opsional)
    private function getFilenameFromGDriveLink($url)
    {
        if (preg_match('/\/file\/d\/[^\/]+\/view\?usp=sharing/', $url)) {
            return null;
        }
        if (preg_match('/\/([^\/?&]+)(\?|$)/', $url, $m)) {
            return urldecode($m[1]);
        }
        return null;
    }
}