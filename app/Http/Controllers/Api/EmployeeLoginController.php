<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class EmployeeLoginController extends Controller
{
    /**
     * Verifikasi login karyawan (employee_id saja)
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|string',
            'ip' => 'required|ip',
        ]);

        $employee = Employee::where('employee_id', $validated['employee_id'])->first();

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Employee verified',
            'data' => [
                'employee_id' => $employee->employee_id,
                'name' => $employee->name,
                'email' => $employee->email,
                'ip' => $validated['ip'],
            ],
        ]);
    }
}
