<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $values = [];
        foreach (array_keys(Setting::DEFAULTS) as $key) {
            $values[$key] = Setting::get($key);
        }

        return view('settings.edit', $values);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'jis_lokal' => 'required|numeric|min:0',
            'jis_import' => 'required|numeric|min:0',
            'min_margin' => 'required|numeric|min:0',
            'company_name' => 'sometimes|required|string|max:100',
            'company_tagline' => 'nullable|string|max:150',
            'company_address' => 'nullable|string|max:300',
            'company_phone' => 'nullable|string|max:50',
            'company_email' => 'nullable|email|max:100',
            'bank_account' => 'nullable|string|max:300',
            'signer_name' => 'nullable|string|max:100',
            'quote_terms' => 'nullable|string|max:2000',
        ]);
        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        return back()->with('ok', 'Pengaturan disimpan.');
    }
}
