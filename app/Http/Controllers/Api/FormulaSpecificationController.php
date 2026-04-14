<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FormulaSpecification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FormulaSpecificationController extends Controller
{
    /**
     * GET /api/specifications
     * Semua data spesifikasi tanpa paginate
     * Query params: formula_id, status, search
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = FormulaSpecification::with([
                'formula:id,formula_no,product_name,customer_id',
                'formula.customer:id,nama_customer',
                'packagingType:id,package_name',
            ]);

            if ($request->filled('formula_id')) {
                $query->where('formula_id', $request->formula_id);
            }

            if ($request->filled('status')) {
                $query->where('status', strtoupper($request->status));
            }

            if ($request->filled('search')) {
                $s = $request->search;
                $query->whereHas('formula', fn($q) =>
                    $q->where('formula_no', 'like', "%{$s}%")
                      ->orWhere('product_name', 'like', "%{$s}%")
                );
            }

            $data = $query->orderByDesc('created_at')->get()->map(fn($spec) => [
                'id'                        => $spec->id,
                'formula_id'                => $spec->formula_id,
                'formula_no'                => $spec->formula?->formula_no,
                'product_name'              => $spec->formula?->product_name,
                'customer'                  => $spec->formula?->customer?->nama_customer,
                'dev_rnd_date'              => $spec->dev_rnd_date?->format('Y-m-d'),
                'color'                     => $spec->color,
                'form_types'                => $spec->form_types,
                'odor'                      => $spec->odor,
                'packaging_type'            => $spec->packagingType?->package_name,
                'homogeneity'               => $spec->homogeneity,
                'ph_standard'               => $spec->ph_standard,
                'ph_result'                 => $spec->ph_result,
                'viscosity_standard_rotor'  => $spec->viscosity_standard_rotor,
                'viscosity_result_rotor'    => $spec->viscosity_result_rotor,
                'revs_standard'             => $spec->revs_standard,
                'revs_result'               => $spec->revs_result,
                'viscosity_time_standard'   => $spec->viscosity_time_standard,
                'viscosity_time_result'     => $spec->viscosity_time_result,
                'angle_standard'            => $spec->angle_standard,
                'angle_result'              => $spec->angle_result,
                'range_standard'            => $spec->range_standard,
                'range_result'              => $spec->range_result,
                'density_standard'          => $spec->density_standard,
                'density_result'            => $spec->density_result,
                'status'                    => $spec->status,
                'status_label'              => $spec->status_label,
                'note'                      => $spec->note,
                'created_at'                => $spec->created_at?->toISOString(),
                'updated_at'                => $spec->updated_at?->toISOString(),
            ]);

            return response()->json([
                'success' => true,
                'total'   => $data->count(),
                'data'    => $data,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data spesifikasi',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/specifications/{id}
     */
    public function show($id): JsonResponse
    {
        try {
            $spec = FormulaSpecification::with([
                'formula:id,formula_no,product_name,customer_id',
                'formula.customer:id,nama_customer',
                'packagingType:id,package_name',
            ])->find($id);

            if (!$spec) {
                return response()->json(['success' => false, 'message' => 'Spesifikasi tidak ditemukan'], 404);
            }

            return response()->json(['success' => true, 'data' => $spec]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
