<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.password');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ], [], ['current_password' => 'password lama', 'password' => 'password baru']);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return back()->with('ok', 'Password diganti.');
    }
}
