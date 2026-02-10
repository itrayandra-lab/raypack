<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\MasterData\AttributeGroup;
use App\Exports\AttributeGroupExport;
use App\Exports\AttributeGroupTemplateExport;
use App\Imports\AttributeGroupImport;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class AttributeGroupController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = AttributeGroup::query();
            
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit attribute groups')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-group" 
                                data-id="'.$row->id.'" 
                                data-code="'.$row->code.'" 
                                data-name="'.$row->name.'" 
                                data-description="'.$row->description.'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete attribute groups')) {
                        $actions .= '
                            <button class="btn btn-danger btn-xs delete-group" data-id="'.$row->id.'">
                                <i class="fa fa-trash"></i>
                            </button>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $page = 'Master Attribute Group';
        return view('pages.admin.master_data.attribute_group.index', compact('page'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create attribute groups')) {
            abort(403);
        }

        $request->validate([
            'code' => 'required|string|max:255|unique:m_attribute_group,code|regex:/^[A-Z_]+$/',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ], [
            'code.regex' => 'Format Code harus huruf besar dan underscore (contoh: PACK_FINISH)'
        ]);

        AttributeGroup::create($request->all());

        return response()->json(['message' => 'Group berhasil ditambahkan']);
    }

    public function update(Request $request, AttributeGroup $attributeGroup)
    {
        if (!auth()->user()->can('edit attribute groups')) {
            abort(403);
        }

        $request->validate([
            'code' => 'required|string|max:255|regex:/^[A-Z_]+$/|unique:m_attribute_group,code,'.$attributeGroup->id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ], [
            'code.regex' => 'Format Code harus huruf besar dan underscore (contoh: PACK_FINISH)'
        ]);

        $attributeGroup->update($request->all());

        return response()->json(['message' => 'Group berhasil diperbarui']);
    }

    public function destroy(AttributeGroup $attributeGroup)
    {
        if (!auth()->user()->can('delete attribute groups')) {
            abort(403);
        }

        if ($attributeGroup->attributes()->exists()) {
            return response()->json(['message' => 'Tidak dapat menghapus group yang memiliki attribute aktif'], 422);
        }

        $attributeGroup->delete();

        return response()->json(['message' => 'Group berhasil dihapus']);
    }

    public function export()
    {
        $export = new AttributeGroupExport();
        return $export->download();
    }

    public function downloadTemplate()
    {
        $template = new AttributeGroupTemplateExport();
        return $template->download();
    }

    public function import(Request $request)
    {
        if (!auth()->user()->can('create attribute groups')) {
            abort(403);
        }

        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048'
        ]);

        $file = $request->file('file');
        $import = new AttributeGroupImport();
        $result = $import->import($file->getPathname());

        if (!$result['success']) {
            return response()->json(['message' => $result['message']], 422);
        }

        $message = "Import selesai.\n";
        $message .= "Attribute Groups - Berhasil: {$result['groupSuccessCount']}\n";
        $message .= "Attributes - Berhasil: {$result['attrSuccessCount']}\n";
        $message .= "Total Gagal: {$result['errorCount']}";
        
        if (!empty($result['errors'])) {
            $message .= "\n\nDetail Error:\n" . implode("\n", $result['errors']);
        }

        return response()->json([
            'message' => $message,
            'successCount' => $result['successCount'],
            'errorCount' => $result['errorCount'],
            'groupSuccessCount' => $result['groupSuccessCount'],
            'attrSuccessCount' => $result['attrSuccessCount'],
            'errors' => $result['errors']
        ]);
    }
}
