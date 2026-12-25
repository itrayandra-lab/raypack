<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.form', ['customer' => new Customer]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validated($request));
        $this->syncAddresses($customer, $request);

        return redirect()->route('customers.index')->with('ok', 'Customer ditambahkan.');
    }

    public function edit(Customer $customer)
    {
        $customer->load('addresses');

        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validated($request, $customer->id));
        $this->syncAddresses($customer, $request);

        return redirect()->route('customers.index')->with('ok', 'Customer diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->quotations()->exists() || $customer->poCustomers()->exists()) {
            return back()->with('error', 'Customer sudah punya quotation atau PO, tidak bisa dihapus.');
        }
        $customer->delete();

        return redirect()->route('customers.index')->with('ok', 'Customer dihapus.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:customers,code,'.$ignoreId,
            'name' => 'required|string|max:150',
            'address' => 'nullable|string',
            'pic_name' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'npwp' => 'nullable|string|max:30',
            'top_days' => 'required|integer|min:0',
            'is_pkp' => 'nullable|boolean',
            'addresses' => 'nullable|array',
            'addresses.*.label' => 'nullable|string|max:50',
            'addresses.*.address' => 'nullable|string',
        ]);
        $data['is_pkp'] = $request->boolean('is_pkp');
        unset($data['addresses']);

        return $data;
    }

    // Alamat pengiriman bisa lebih dari satu; baris kosong diabaikan.
    private function syncAddresses(Customer $customer, Request $request): void
    {
        $customer->addresses()->delete();
        foreach ($request->input('addresses', []) as $row) {
            if (filled($row['address'] ?? null)) {
                $customer->addresses()->create(['label' => $row['label'] ?? null, 'address' => $row['address']]);
            }
        }
    }
}
