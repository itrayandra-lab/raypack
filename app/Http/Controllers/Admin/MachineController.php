<?php

namespace App\Http\Controllers\Admin;

use App\Models\Machine;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class MachineController extends Controller
{
    /**
     * Display a listing of machines.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Machine::select(['id', 'name', 'limit', 'unit', 'created_at', 'updated_at']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('created_at', fn($row) => $row->created_at?->translatedFormat('d F Y H:i'))
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit machine')
                        ? '<button class="btn btn-xs btn-primary edit-machine"
                            data-id="' . $row->id . '"
                            data-name="' . e($row->name) . '"
                            data-limit="' . e($row->limit) . '"
                            data-unit="' . e($row->unit) . '">
                            <i class="fa fa-edit"></i>
                          </button>'
                        : '';

                    $deleteButton = auth()->user()->hasPermissionTo('delete machine')
                        ? '<form action="' . route('machine.destroy', $row->id) . '" method="POST" class="delete-form d-inline">
                            ' . csrf_field() . '
                            ' . method_field('DELETE') . '
                            <button type="submit" class="btn btn-xs btn-danger delete-machine">
                                <i class="fa fa-trash"></i>
                            </button>
                          </form>'
                        : '';

                    return '<div class="action-buttons">' . $editButton . ' ' . $deleteButton . '</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.master_data.machine.index')->with('page', 'Machine');
    }

    /**
     * Store a newly created machine in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'limit' => 'required|integer|min:0',
            'unit' => 'required|string|max:50',
        ]);

        Machine::create([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'limit' => $request->limit,
            'unit' => strtoupper($request->unit),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Machine has been successfully created.',
        ]);
    }

    /**
     * Show the form for editing the specified machine.
     */
    public function edit($id)
    {
        $machine = Machine::findOrFail($id);
        return response()->json($machine);
    }

    /**
     * Update the specified machine in storage.
     */
    public function update(Request $request, $id)
    {
        $machine = Machine::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100',
            'limit' => 'required|integer|min:0',
            'unit' => 'required|string|max:50',
        ]);

        $machine->update([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'limit' => $request->limit,
            'unit' => strtoupper($request->unit),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Machine has been successfully updated.',
        ]);
    }

    /**
     * Remove the specified machine from storage.
     */
    public function destroy($id)
    {
        $machine = Machine::findOrFail($id);
        $machine->delete();

        return response()->json([
            'success' => true,
            'message' => 'Machine has been successfully deleted.',
        ]);
    }
}
