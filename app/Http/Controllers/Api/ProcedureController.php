<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FormulaProcedure;
use App\Models\Formula;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProcedureController extends Controller
{
    /**
     * List semua formula beserta seluruh steps prosedurnya
     * GET /api/procedures
     * Query params: formula_id, search, per_page, paginate=false
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Formula::with([
                'customer:id,nama_customer,greeting',
                'procedures' => fn($q) => $q->orderBy('step_no'),
            ])->whereHas('procedures');

            if ($request->filled('formula_id')) {
                $query->where('id', $request->formula_id);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('formula_no', 'like', "%{$search}%")
                      ->orWhere('product_name', 'like', "%{$search}%")
                      ->orWhereHas('procedures', function ($p) use ($search) {
                          $p->where('description', 'like', "%{$search}%")
                            ->orWhere('phase', 'like', "%{$search}%");
                      });
                });
            }

            $transform = function ($formula) {
                return [
                    'formula_id'   => $formula->id,
                    'formula_no'   => $formula->formula_no,
                    'product_name' => $formula->product_name,
                    'customer'     => $formula->customer,
                    'total_steps'  => $formula->procedures->count(),
                    'steps'        => $formula->procedures->values(),
                ];
            };

            if ($request->get('paginate') === 'false') {
                $data = $query->orderBy('id', 'desc')->get()->map($transform);
            } else {
                $paginated = $query->orderBy('id', 'desc')->paginate($request->get('per_page', 20));
                $paginated->getCollection()->transform($transform);
                $data = $paginated;
            }

            return response()->json([
                'success' => true,
                'message' => 'Data prosedur berhasil diambil',
                'data'    => $data,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data prosedur',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Detail satu prosedur by ID
     * GET /api/procedures/{id}
     */
    public function show($id): JsonResponse
    {
        try {
            $procedure = FormulaProcedure::with([
                'formula:id,formula_no,product_name,customer_id,netto,unit,status,trial_date',
                'formula.customer:id,nama_customer,greeting,address,phone',
            ])->find($id);

            if (!$procedure) {
                return response()->json([
                    'success' => false,
                    'message' => 'Prosedur tidak ditemukan',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data prosedur berhasil diambil',
                'data'    => $procedure,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data prosedur',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Semua prosedur milik satu formula, dikelompokkan per phase
     * GET /api/procedures/by-formula/{formulaId}
     */
    public function byFormula($formulaId): JsonResponse
    {
        try {
            $formula = Formula::with([
                'customer:id,nama_customer,greeting',
                'procedures' => fn($q) => $q->orderBy('step_no'),
            ])->find($formulaId);

            if (!$formula) {
                return response()->json([
                    'success' => false,
                    'message' => 'Formula tidak ditemukan',
                ], 404);
            }

            $grouped = $formula->procedures->groupBy('phase')->map(function ($steps, $phase) {
                return [
                    'phase' => $phase,
                    'steps' => $steps->values(),
                ];
            })->values();

            return response()->json([
                'success' => true,
                'message' => 'Data prosedur berhasil diambil',
                'data'    => [
                    'formula_no'   => $formula->formula_no,
                    'product_name' => $formula->product_name,
                    'customer'     => $formula->customer,
                    'total_steps'  => $formula->procedures->count(),
                    'phases'       => $grouped,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data prosedur',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
