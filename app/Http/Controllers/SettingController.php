<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('settings.edit', [
            'jis_lokal' => Setting::get('jis_lokal'),
            'jis_import' => Setting::get('jis_import'),
            'min_margin' => Setting::get('min_margin'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'jis_lokal' => 'required|numeric|min:0',
            'jis_import' => 'required|numeric|min:0',
            'min_margin' => 'required|numeric|min:0',
        ]);
        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        return back()->with('ok', 'Pengaturan disimpan.');
    }
}
