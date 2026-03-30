<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class AttributeController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Attribute::with('group');

            if ($request->has('group_id') && $request->group_id) {
                $query->where('group_id', $request->group_id);
            }
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('group_name', function($row) {
                    return $row->group ? '<span class="badge badge-primary">'.$row->group->name.'</span>' : '-';
                })
                ->addColumn('is_active', function($row) {
                    return $row->is_active 
                        ? '<span class="badge badge-success">Active</span>' 
                        : '<span class="badge badge-danger">Inactive</span>';
                })
                ->addColumn('data_type', function($row) {
                    return '<span class="badge badge-info">'.$row->data_type.'</span>';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit attributes')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-attribute" 
                                data-id="'.$row->id.'" 
                                data-group_id="'.$row->group_id.'" 
                                data-code="'.$row->code.'" 
                                data-name="'.$row->name.'" 
                                data-description="'.$row->description.'"
                                data-data_type="'.$row->data_type.'"
                                data-is_active="'.$row->is_active.'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete attributes')) {
                        $actions .= '
                            <button class="btn btn-danger btn-xs delete-attribute" data-id="'.$row->id.'">
                                <i class="fa fa-trash"></i>
                            </button>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->rawColumns(['group_name', 'is_active', 'data_type', 'action'])
                ->make(true);
        }

        $page = 'Master Attribute';
        $groups = AttributeGroup::orderBy('name')->get();
        return view('pages.admin.master_data.attribute.index', compact('page', 'groups'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create attributes')) {
            abort(403);
        }

        $request->validate([
            'group_id' => 'required|exists:m_attribute_group,id',
            'code' => 'required|string|max:255|unique:m_attribute,code|regex:/^[A-Z0-9_]+$/',
            'name' => 'required|string|max:255',
            'data_type' => 'required|in:boolean,text,number,option',
            'description' => 'nullable|string',
            'is_active' => 'boolean'
        ]);

        Attribute::create($request->all());

        return response()->json(['message' => 'Attribute berhasil ditambahkan']);
    }

    public function update(Request $request, Attribute $attribute)
    {
        if (!auth()->user()->can('edit attributes')) {
            abort(403);
        }

        $request->validate([
            'group_id' => 'required|exists:m_attribute_group,id',
            'code' => 'required|string|max:255|regex:/^[A-Z0-9_]+$/|unique:m_attribute,code,'.$attribute->id,
            'name' => 'required|string|max:255',
            'data_type' => 'required|in:boolean,text,number,option',
            'description' => 'nullable|string',
            'is_active' => 'boolean'
        ]);

        $attribute->update($request->all());

        return response()->json(['message' => 'Attribute berhasil diperbarui']);
    }

    public function destroy(Attribute $attribute)
    {
        if (!auth()->user()->can('delete attributes')) {
            abort(403);
        }

        $attribute->delete();

        return response()->json(['message' => 'Attribute berhasil dihapus']);
    }
}
