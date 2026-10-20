<?php

namespace App\Http\Controllers\Public;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeInventoryController extends Controller
{
    /**
     * Halaman publik (tanpa login) untuk pengisian inventaris karyawan.
     */
    public function create()
    {
        $employees = Employee::query()
            ->with([
                'division:id,division_name',
                'company:id,nama',
            ])
            ->where('status', 'Active')
            ->orderBy('name')
            ->get()
            ->map(function (Employee $employee) {
                return [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'employee_number' => $employee->employee_id,
                    'division' => $employee->division?->division_name,
                    'company' => $employee->company?->nama,
                ];
            })
            ->values();

        return view('pages.public.employee_inventory_form', [
            'employees' => $employees,
            'categories' => EmployeeInventory::CATEGORIES,
            'conditions' => EmployeeInventory::CONDITIONS,
        ]);
    }

    /**
     * Simpan satu atau beberapa barang inventaris sekaligus.
     */
    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => ['required', 'integer', 'exists:m_employee,id'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.category' => ['required', 'string', 'max:100'],
            'items.*.category_other' => ['nullable', 'string', 'max:100'],
            'items.*.brand' => ['nullable', 'string', 'max:255'],
            'items.*.model' => ['nullable', 'string', 'max:255'],
            'items.*.specifications' => ['nullable', 'string', 'max:2000'],
            'items.*.serial_number' => ['nullable', 'string', 'max:255'],
            'items.*.condition' => ['required', Rule::in(EmployeeInventory::CONDITIONS)],
            'items.*.received_date' => ['nullable', 'date'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
            'items.*.photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
        ], [
            'employee_id.required' => 'Silakan pilih nama karyawan terlebih dahulu.',
            'employee_id.exists' => 'Karyawan yang dipilih tidak ditemukan.',
            'items.required' => 'Tambahkan minimal satu barang inventaris.',
            'items.array' => 'Data barang tidak valid.',
            'items.min' => 'Tambahkan minimal satu barang inventaris.',
            'items.max' => 'Maksimal 20 barang dalam satu pengiriman.',
            'items.*.item_name.required' => 'Nama barang wajib diisi.',
            'items.*.item_name.max' => 'Nama barang maksimal 255 karakter.',
            'items.*.category.required' => 'Kategori barang wajib dipilih.',
            'items.*.condition.required' => 'Kondisi barang wajib dipilih.',
            'items.*.condition.in' => 'Kondisi barang tidak valid.',
            'items.*.received_date.date' => 'Tanggal diterima tidak valid.',
            'items.*.photo.image' => 'Foto barang harus berupa gambar.',
            'items.*.photo.mimes' => 'Foto barang harus berformat JPG, PNG, atau WEBP.',
            'items.*.photo.max' => 'Ukuran foto barang maksimal 10 MB.',
        ], [
            'employee_id' => 'nama karyawan',
            'items.*.item_name' => 'nama barang',
            'items.*.category' => 'kategori',
            'items.*.condition' => 'kondisi barang',
            'items.*.received_date' => 'tanggal diterima',
            'items.*.photo' => 'foto barang',
        ]);

        $items = $request->input('items', []);

        // "Lainnya" harus disertai nama kategori baru.
        foreach ($items as $index => $item) {
            if (($item['category'] ?? null) === 'Lainnya' && trim((string) ($item['category_other'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    "items.{$index}.category_other" => 'Sebutkan kategori lainnya.',
                ]);
            }
        }

        $employee = Employee::findOrFail($request->input('employee_id'));
        $savedFiles = [];

        try {
            DB::transaction(function () use ($items, $employee, $request, &$savedFiles) {
                foreach ($items as $index => $item) {
                    $category = $item['category'] === 'Lainnya'
                        ? trim($item['category_other'])
                        : trim($item['category']);

                    $data = [
                        'employee_id' => $employee->id,
                        'item_name' => trim($item['item_name']),
                        'category' => $category,
                        'brand' => $this->nullableString($item['brand'] ?? null),
                        'model' => $this->nullableString($item['model'] ?? null),
                        'specifications' => $this->nullableString($item['specifications'] ?? null),
                        'serial_number' => $this->nullableString($item['serial_number'] ?? null),
                        'condition' => $item['condition'],
                        'received_date' => ! empty($item['received_date']) ? $item['received_date'] : null,
                        'notes' => $this->nullableString($item['notes'] ?? null),
                    ];

                    if ($request->hasFile("items.{$index}.photo")) {
                        $path = FileHelper::saveFile(
                            $request->file("items.{$index}.photo"),
                            'employee-inventories/'.$employee->id,
                            'inventaris'
                        );

                        $savedFiles[] = $path;
                        $data['photo'] = 'storage/'.$path;
                    }

                    EmployeeInventory::create($data);
                }
            });
        } catch (\Throwable $e) {
            foreach ($savedFiles as $path) {
                FileHelper::deleteFile($path);
            }

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Data gagal disimpan. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data inventaris berhasil dikirim.',
            'count' => count($items),
            'employee' => $employee->name,
        ]);
    }

    private function nullableString($value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
