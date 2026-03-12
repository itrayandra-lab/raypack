<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Company;
use App\Models\Division;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    /**
     * Get all users with their company, division, and employee information
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = User::with([
                'employee.company:id,nama,code',
                'employee.division:id,division_name,code_div',
                'companies:id,nama,code',
                'roles:id,name'
            ])->where('is_active', true);

            // Filter by company if provided
            if ($request->has('company_id') && $request->company_id) {
                $query->whereHas('companies', function($q) use ($request) {
                    $q->where('m_company.id', $request->company_id);
                });
            }

            // Filter by division if provided
            if ($request->has('division_id') && $request->division_id) {
                $query->whereHas('employee.division', function($q) use ($request) {
                    $q->where('id', $request->division_id);
                });
            }

            // Search by name or email
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            }

            $users = $query->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'Users retrieved successfully',
                'data' => $users->items(),
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                    'from' => $users->firstItem(),
                    'to' => $users->lastItem()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve users',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get specific user with detailed information
     */
    public function show($id): JsonResponse
    {
        try {
            $user = User::with([
                'employee.company:id,nama,code,address,phone,email',
                'employee.division:id,division_name,code_div',
                'companies:id,nama,code',
                'roles:id,name,guard_name',
                'permissions:id,name,guard_name'
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'User retrieved successfully',
                'data' => $user
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Get all companies
     */
    public function companies(): JsonResponse
    {
        try {
            $companies = Company::select('id', 'nama', 'code', 'address', 'phone', 'email')
                ->orderBy('nama')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Companies retrieved successfully',
                'data' => $companies
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve companies',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all divisions
     */
    public function divisions(): JsonResponse
    {
        try {
            $divisions = Division::select('id', 'division_name', 'code_div')
                ->orderBy('division_name')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Divisions retrieved successfully',
                'data' => $divisions
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve divisions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all employees
     */
    public function employees(Request $request): JsonResponse
    {
        try {
            $query = Employee::with([
                'company:id,nama,code',
                'division:id,division_name,code_div',
                'user:id,name,email,is_active'
            ]);

            // Filter by company if provided
            if ($request->has('company_id') && $request->company_id) {
                $query->where('company_id', $request->company_id);
            }

            // Filter by division if provided
            if ($request->has('division_id') && $request->division_id) {
                $query->where('division_id', $request->division_id);
            }

            // Search by name or employee_id
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('employee_id', 'like', "%{$search}%");
                });
            }

            $employees = $query->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'Employees retrieved successfully',
                'data' => $employees->items(),
                'pagination' => [
                    'current_page' => $employees->currentPage(),
                    'last_page' => $employees->lastPage(),
                    'per_page' => $employees->perPage(),
                    'total' => $employees->total(),
                    'from' => $employees->firstItem(),
                    'to' => $employees->lastItem()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve employees',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get employees by company
     */
    public function employeesByCompany($companyId): JsonResponse
    {
        try {
            $employees = Employee::with([
                'division:id,division_name,code_div',
                'user:id,name,email,is_active'
            ])
            ->where('company_id', $companyId)
            ->orderBy('name')
            ->get();

            return response()->json([
                'success' => true,
                'message' => 'Employees retrieved successfully',
                'data' => $employees
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve employees',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get employees by division
     */
    public function employeesByDivision($divisionId): JsonResponse
    {
        try {
            $employees = Employee::with([
                'company:id,nama,code',
                'user:id,name,email,is_active'
            ])
            ->where('division_id', $divisionId)
            ->orderBy('name')
            ->get();

            return response()->json([
                'success' => true,
                'message' => 'Employees retrieved successfully',
                'data' => $employees
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve employees',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user statistics
     */
    public function statistics(): JsonResponse
    {
        try {
            $stats = [
                'total_users' => User::count(),
                'active_users' => User::where('is_active', true)->count(),
                'inactive_users' => User::where('is_active', false)->count(),
                'total_companies' => Company::count(),
                'total_divisions' => Division::count(),
                'total_employees' => Employee::count(),
                'users_by_company' => Company::withCount('users')->get(['id', 'nama', 'code', 'users_count']),
                'employees_by_division' => Division::withCount(['employees' => function($query) {
                    $query->whereHas('user');
                }])->get(['id', 'division_name', 'code_div', 'employees_count'])
            ];

            return response()->json([
                'success' => true,
                'message' => 'Statistics retrieved successfully',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}