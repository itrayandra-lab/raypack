<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use Illuminate\Http\Request;

class BankController extends Controller
{
    public function list()
    {
        $banks = Bank::active()->select('id', 'bank_name', 'bank_code')->orderBy('bank_name')->get();
        return response()->json(['success' => true, 'data' => $banks]);
    }

    public function show($id)
    {
        $bank = Bank::findOrFail($id);
        return response()->json(['success' => true, 'data' => $bank]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bank_name'  => 'required|string|max:255',
            'bank_code'  => 'nullable|string|max:20|unique:m_bank,bank_code',
            'swift_code' => 'nullable|string|max:20',
            'status'     => 'required|in:Active,Inactive',
        ]);

        $bank = Bank::create($validated);

        return response()->json(['success' => true, 'message' => 'Bank berhasil ditambahkan', 'data' => $bank]);
    }

    public function update(Request $request, $id)
    {
        $bank = Bank::findOrFail($id);

        $validated = $request->validate([
            'bank_name'  => 'required|string|max:255',
            'bank_code'  => 'nullable|string|max:20|unique:m_bank,bank_code,' . $id,
            'swift_code' => 'nullable|string|max:20',
            'status'     => 'required|in:Active,Inactive',
        ]);

        $bank->update($validated);

        return response()->json(['success' => true, 'message' => 'Bank berhasil diperbarui', 'data' => $bank]);
    }

    public function destroy($id)
    {
        Bank::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Bank berhasil dihapus']);
    }
}
