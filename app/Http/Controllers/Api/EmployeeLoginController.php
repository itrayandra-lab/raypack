<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class EmployeeLoginController extends Controller
{
    /**
     * Verifikasi login karyawan (username + security + ip)
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'security' => 'required|string',
            'ip' => 'required|ip',
        ]);

        $username = trim($validated['username']);
        $employee = Employee::where('employee_id', $username)
            ->orWhere('name', 'like', $username)
            ->orWhere('name', 'like', strtoupper($username))
            ->first();

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan',
            ], 404);
        }

        $expected = $this->buildSecurityCode($employee->name, $employee->employee_id);

        if (strtolower(trim($validated['security'])) !== strtolower($expected)) {
            return response()->json([
                'success' => false,
                'message' => 'Security code tidak sesuai',
            ], 401);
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

    /**
     * Rangkai security code dari nama + employee_id
     *
     * - 1 kata  : 3 huruf awal kata pertama  (Aulia        -> aul)
     * - 2 kata  : 2 huruf awal + 1 huruf awal (Aulia Zahra  -> auz)
     * - 3 kata  : 1 huruf awal tiap kata     (Rizki Putra Ramadhan -> rpr)
     * - >3 kata : 3 kata pertama saja (1 huruf awal tiap kata)
     * lalu ditambah 3 digit terakhir employee_id (10020 -> 020)
     */
    protected function buildSecurityCode(string $name, string $employeeId): string
    {
        $words = array_values(array_filter(preg_split('/\s+/', strtolower(trim($name)))));

        $count = count($words);
        if ($count === 0) {
            return '';
        }

        $count = min($count, 3);
        $letters = '';
        for ($i = 0; $i < $count; $i++) {
            $take = ($i === 0) ? (4 - $count) : 1;
            $letters .= substr($words[$i], 0, $take);
        }

        $digits = substr((string) $employeeId, -3);

        return $letters . $digits;
    }
}
