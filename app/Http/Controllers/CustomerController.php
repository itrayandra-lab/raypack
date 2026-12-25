<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        return view('customers.form', ['customer' => new Customer(['code' => $this->nextCode()])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(fn () => $this->syncAddresses(Customer::create($data), $request));

        return redirect()->route('customers.index')->with('ok', 'Customer ditambahkan.');
    }

    // Ringkasan satu customer: penawaran, pesanan, dan tagihannya.
    public function show(Customer $customer)
    {
        $customer->load(['addresses', 'quotations' => fn ($q) => $q->latest('id'), 'poCustomers' => fn ($q) => $q->latest('id')]);
        $invoices = Invoice::whereIn('po_customer_id', $customer->poCustomers->pluck('id'))->latest('id')->get();

        return view('customers.show', compact('customer', 'invoices'));
    }

    public function edit(Customer $customer)
    {
        $customer->load('addresses');

        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $this->validated($request, $customer->id);
        DB::transaction(function () use ($customer, $data, $request) {
            $customer->update($data);
            $this->syncAddresses($customer, $request);
        });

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

    // Kode mengikuti format Raypack: A00101, A00102, dan seterusnya.
    private function nextCode(): string
    {
        $last = Customer::where('code', 'like', 'A%')->pluck('code')
            ->filter(fn ($c) => preg_match('/^A\d+$/', $c))->map(fn ($c) => (int) substr($c, 1))->max();

        return sprintf('A%05d', max(100, (int) $last) + 1);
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
