<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use Illuminate\Http\Request;

class FormulationController extends Controller
{
    public function index(Request $request)
    {
        try {
            // Base relations - hanya data dasar formula
            $baseRelations = [
                'sampleRequest',
                'customer',
                'sales',
                'formulator',
                'operator',
                'details.ingredientMaster',
                'details.ingredientInciMap',
                'details.supplier',
                'details.ingredientFunction'
            ];

            $query = Formula::with($baseRelations);

            // Search berdasarkan formula_no
            if ($request->has('formula_no')) {
                $query->where('formula_no', 'like', '%' . $request->formula_no . '%');
            }
            
            // Search general (formula_no atau product_name)
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('formula_no', 'like', '%' . $search . '%')
                      ->orWhere('product_name', 'like', '%' . $search . '%');
                });
            }

            // Filter berdasarkan status jika ada
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Filter berdasarkan customer_id jika ada
            if ($request->has('customer_id')) {
                $query->where('customer_id', $request->customer_id);
            }

            // Filter berdasarkan tanggal
            if ($request->has('start_date')) {
                $query->whereDate('trial_date', '>=', $request->start_date);
            }

            if ($request->has('end_date')) {
                $query->whereDate('trial_date', '<=', $request->end_date);
            }

            // Sorting
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $request->get('per_page', 50);
            
            if ($request->has('paginate') && $request->paginate === 'false') {
                $formulations = $query->get();
            } else {
                $formulations = $query->paginate($perPage);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data formulasi berhasil diambil',
                'data' => $formulations
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            // Load hanya data dasar formula
            $baseRelations = [
                'sampleRequest',
                'customer',
                'sales',
                'formulator',
                'operator',
                'creator',
                'updater',
                'details.ingredientMaster',
                'details.ingredientInciMap',
                'details.supplier',
                'details.ingredientFunction'
            ];

            $formulation = Formula::with($baseRelations)->find($id);

            if (!$formulation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data formulasi tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data formulasi berhasil diambil',
                'data' => $formulation
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    public function specification($id)
    {
        try {
            $formula = Formula::with(['specification.packagingType'])->find($id);

            if (!$formula) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data formulasi tidak ditemukan'
                ], 404);
            }

            if (!$formula->specification) {
                return response()->json([
                    'success' => false,
                    'message' => 'Specification tidak ditemukan untuk formula ini'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data specification berhasil diambil',
                'data' => $formula->specification
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    public function approval($id)
    {
        try {
            $formula = Formula::with([
                'productApproval.manufacture',
                'productApproval.creator',
                'productApproval.updater',
                'productApproval.signoffs',
                'productApproval.attachments'
            ])->find($id);

            if (!$formula) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data formulasi tidak ditemukan'
                ], 404);
            }

            if (!$formula->productApproval) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product approval tidak ditemukan untuk formula ini'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data product approval berhasil diambil',
                'data' => $formula->productApproval
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    public function procedures($id)
    {
        try {
            $formula = Formula::with(['procedures'])->find($id);

            if (!$formula) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data formulasi tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data procedures berhasil diambil',
                'data' => $formula->procedures
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
