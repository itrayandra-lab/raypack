<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use Illuminate\Http\Request;

class CustomerAddressController extends Controller
{
    /**
     * GET /customer-addresses?customer_id=1
     * Ambil semua alamat pengiriman milik suatu customer
     */
    public function index(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
        ]);

        $addresses = CustomerAddress::where('customer_id', $request->customer_id)
            ->orderByDesc('is_primary')
            ->get();

        return response()->json(['success' => true, 'data' => $addresses]);
    }

    /**
     * POST /customer-addresses
     * Tambah alamat baru ke suatu customer
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id'   => 'required|exists:m_customer,id',
            'name'          => 'required|string|max:255',
            'phone_number'  => 'nullable|string|max:20',
            'receiver_name' => 'nullable|string|max:255',
            'address'       => 'required|string',
            'is_primary'    => 'boolean',
        ]);

        if (!empty($validated['is_primary'])) {
            CustomerAddress::where('customer_id', $validated['customer_id'])
                ->update(['is_primary' => false]);
        }

        $address = CustomerAddress::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil ditambahkan',
            'data'    => $address,
        ]);
    }

    /**
     * PUT /customer-addresses/{id}
     * Update alamat
     */
    public function update(Request $request, $id)
    {
        $address = CustomerAddress::findOrFail($id);

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'phone_number'  => 'nullable|string|max:20',
            'receiver_name' => 'nullable|string|max:255',
            'address'       => 'required|string',
            'is_primary'    => 'boolean',
        ]);

        if (!empty($validated['is_primary'])) {
            CustomerAddress::where('customer_id', $address->customer_id)
                ->where('id', '!=', $id)
                ->update(['is_primary' => false]);
        }

        $address->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil diperbarui',
            'data'    => $address,
        ]);
    }

    /**
     * DELETE /customer-addresses/{id}
     */
    public function destroy($id)
    {
        $address = CustomerAddress::findOrFail($id);
        $address->delete();

        return response()->json(['success' => true, 'message' => 'Alamat berhasil dihapus']);
    }
}
