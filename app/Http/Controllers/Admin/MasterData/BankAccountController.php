<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use Illuminate\Http\Request;

class BankAccountController extends Controller
{
    // Map tipe ke model class
    private array $typeMap = [
        'customer' => \App\Models\Customer::class,
        'supplier' => \App\Models\Supplier::class,
        'company'  => \App\Models\Company::class,
        'employee' => \App\Models\Employee::class,
    ];

    /**
     * GET /bank-accounts?type=customer&id=1
     * Ambil semua rekening milik suatu entity
     */
    public function index(Request $request)
    {
        $request->validate([
            'type' => 'required|in:customer,supplier,company,employee',
            'id'   => 'required|integer',
        ]);

        $modelClass = $this->typeMap[$request->type];

        $accounts = BankAccount::with('bank:id,bank_name,bank_code')
            ->where('accountable_type', $modelClass)
            ->where('accountable_id', $request->id)
            ->orderByDesc('is_primary')
            ->get();

        return response()->json(['success' => true, 'data' => $accounts]);
    }

    /**
     * POST /bank-accounts
     * Tambah rekening baru ke suatu entity
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type'           => 'required|in:customer,supplier,company,employee',
            'id'             => 'required|integer',
            'bank_id'        => 'required|exists:m_bank,id',
            'account_number' => 'required|string|max:50',
            'account_name'   => 'required|string|max:255',
            'branch'         => 'nullable|string|max:255',
            'is_primary'     => 'boolean',
            'notes'          => 'nullable|string',
        ]);

        $modelClass = $this->typeMap[$validated['type']];

        // Jika set sebagai primary, reset primary lainnya
        if (!empty($validated['is_primary'])) {
            BankAccount::where('accountable_type', $modelClass)
                ->where('accountable_id', $validated['id'])
                ->update(['is_primary' => false]);
        }

        $account = BankAccount::create([
            'bank_id'          => $validated['bank_id'],
            'accountable_type' => $modelClass,
            'accountable_id'   => $validated['id'],
            'account_number'   => $validated['account_number'],
            'account_name'     => $validated['account_name'],
            'branch'           => $validated['branch'] ?? null,
            'is_primary'       => $validated['is_primary'] ?? false,
            'notes'            => $validated['notes'] ?? null,
        ]);

        $account->load('bank:id,bank_name,bank_code');

        return response()->json([
            'success' => true,
            'message' => 'Rekening berhasil ditambahkan',
            'data'    => $account,
        ]);
    }

    /**
     * PUT /bank-accounts/{id}
     * Update rekening
     */
    public function update(Request $request, $id)
    {
        $account = BankAccount::findOrFail($id);

        $validated = $request->validate([
            'bank_id'        => 'required|exists:m_bank,id',
            'account_number' => 'required|string|max:50',
            'account_name'   => 'required|string|max:255',
            'branch'         => 'nullable|string|max:255',
            'is_primary'     => 'boolean',
            'notes'          => 'nullable|string',
        ]);

        // Jika set sebagai primary, reset primary lainnya
        if (!empty($validated['is_primary'])) {
            BankAccount::where('accountable_type', $account->accountable_type)
                ->where('accountable_id', $account->accountable_id)
                ->where('id', '!=', $id)
                ->update(['is_primary' => false]);
        }

        $account->update($validated);
        $account->load('bank:id,bank_name,bank_code');

        return response()->json([
            'success' => true,
            'message' => 'Rekening berhasil diperbarui',
            'data'    => $account,
        ]);
    }

    /**
     * DELETE /bank-accounts/{id}
     */
    public function destroy($id)
    {
        $account = BankAccount::findOrFail($id);
        $account->delete();

        return response()->json(['success' => true, 'message' => 'Rekening berhasil dihapus']);
    }
}
