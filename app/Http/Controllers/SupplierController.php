<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('suppliers.form', ['supplier' => new Supplier(['currency' => 'IDR', 'exchange_rate' => 1, 'origin_type' => 'LOKAL'])]);
    }

    public function store(Request $request)
    {
        Supplier::create($this->validated($request));

        return redirect()->route('suppliers.index')->with('ok', 'Supplier ditambahkan.');
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.form', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validated($request, $supplier->id));

        return redirect()->route('suppliers.index')->with('ok', 'Supplier diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->poSuppliers()->exists()) {
            return back()->with('error', 'Supplier sudah punya PO, tidak bisa dihapus.');
        }
        $supplier->delete();

        return redirect()->route('suppliers.index')->with('ok', 'Supplier dihapus.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:suppliers,code,'.$ignoreId,
            'name' => 'required|string|max:150',
            'origin_type' => 'required|in:LOKAL,IMPORT',
            'currency' => 'required|in:IDR,USD,RMB',
            'exchange_rate' => 'required|numeric|min:0.0001',
            'country' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'pic_name' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
        ]);
        // Rupiah tidak punya kurs konversi.
        if ($data['currency'] === 'IDR') {
            $data['exchange_rate'] = 1;
        }

        return $data;
    }
}
