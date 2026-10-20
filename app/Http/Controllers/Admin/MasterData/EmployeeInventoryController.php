<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\EmployeeInventory;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class EmployeeInventoryController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = EmployeeInventory::query()
                ->with(['employee.division', 'employee.company'])
                ->select('m_employee_inventories.*');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('employee_info', function (EmployeeInventory $row) {
                    $name = e($row->employee?->name ?? '-');
                    $number = e($row->employee?->employee_id ?? '-');
                    $division = e($row->employee?->division?->division_name ?? '-');

                    return '<strong>'.$name.'</strong><br>'
                        .'<small class="text-muted">'.$number.' &bull; '.$division.'</small>';
                })
                ->addColumn('item_info', function (EmployeeInventory $row) {
                    $html = '<strong>'.e($row->item_name).'</strong>';
                    $meta = array_filter([$row->brand, $row->model]);

                    if (! empty($meta)) {
                        $html .= '<br><small class="text-muted">'.e(implode(' • ', $meta)).'</small>';
                    }

                    return $html;
                })
                ->editColumn('category', function (EmployeeInventory $row) {
                    return '<span class="label label-default">'.e($row->category).'</span>';
                })
                ->editColumn('condition', function (EmployeeInventory $row) {
                    $class = match ($row->condition) {
                        'Baik' => 'success',
                        'Rusak Ringan' => 'warning',
                        'Rusak Berat' => 'danger',
                        default => 'default',
                    };

                    return '<span class="label label-'.$class.'">'.e($row->condition).'</span>';
                })
                ->editColumn('received_date', function (EmployeeInventory $row) {
                    return $row->received_date ? $row->received_date->format('d/m/Y') : '-';
                })
                ->editColumn('created_at', function (EmployeeInventory $row) {
                    return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('photo', function (EmployeeInventory $row) {
                    if (! $row->photo) {
                        return '<span class="text-muted">-</span>';
                    }

                    $url = e($row->photo_url);

                    return '<a href="'.$url.'" target="_blank" rel="noopener">'
                        .'<img src="'.$url.'" alt="Foto barang" class="inventory-thumb">'
                        .'</a>';
                })
                ->addColumn('action', function (EmployeeInventory $row) {
                    $actions = '<div class="btn-group">';
                    $actions .= '<button type="button" class="btn btn-info btn-xs view-inventory" data-id="'.$row->id.'" title="Detail">'
                        .'<i class="fa fa-eye"></i></button>';

                    if (auth()->user()->can('delete employees')) {
                        $actions .= '<form action="'.route('employee-inventories.destroy', $row->id).'" method="POST" style="display:inline;">'
                            .csrf_field()
                            .method_field('DELETE')
                            .'<button type="submit" class="btn btn-danger btn-xs delete-inventory" title="Hapus">'
                            .'<i class="fa fa-trash"></i></button>'
                            .'</form>';
                    }

                    $actions .= '</div>';

                    return $actions;
                })
                ->filterColumn('employee_info', function ($query, $keyword) {
                    $query->whereHas('employee', function ($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%")
                            ->orWhere('employee_id', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('item_info', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('item_name', 'like', "%{$keyword}%")
                            ->orWhere('brand', 'like', "%{$keyword}%")
                            ->orWhere('model', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['employee_info', 'item_info', 'category', 'condition', 'photo', 'action'])
                ->make(true);
        }

        $page = 'Inventaris Karyawan';
        $shareUrl = route('public.employee-inventory.create');

        return view('pages.admin.master_data.employee_inventory.index', [
            'page' => $page,
            'shareUrl' => $shareUrl,
            'qrDataUri' => qr_generate_data_uri($shareUrl, ['size' => 420, 'margin' => 12, 'logo' => false]),
            'totalItems' => EmployeeInventory::count(),
            'totalEmployees' => EmployeeInventory::distinct()->count('employee_id'),
        ]);
    }

    public function show(EmployeeInventory $employeeInventory)
    {
        $employeeInventory->load(['employee.division', 'employee.company']);
        $employee = $employeeInventory->employee;

        return response()->json([
            'id' => $employeeInventory->id,
            'employee_name' => $employee?->name ?? '-',
            'employee_number' => $employee?->employee_id ?? '-',
            'division' => $employee?->division?->division_name ?? '-',
            'company' => $employee?->company?->nama ?? '-',
            'item_name' => $employeeInventory->item_name,
            'category' => $employeeInventory->category,
            'brand' => $employeeInventory->brand,
            'model' => $employeeInventory->model,
            'specifications' => $employeeInventory->specifications,
            'serial_number' => $employeeInventory->serial_number,
            'condition' => $employeeInventory->condition,
            'photo_url' => $employeeInventory->photo_url,
            'received_date' => $employeeInventory->received_date?->format('d/m/Y'),
            'notes' => $employeeInventory->notes,
            'created_at' => $employeeInventory->created_at?->format('d/m/Y H:i'),
        ]);
    }

    public function destroy(EmployeeInventory $employeeInventory)
    {
        if ($employeeInventory->photo) {
            FileHelper::deleteFile($employeeInventory->photo);
        }

        $employeeInventory->delete();

        return response()->json([
            'message' => 'Data inventaris berhasil dihapus.',
        ]);
    }
}
