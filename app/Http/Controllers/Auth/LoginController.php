<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect('/portal/home')->with('info', 'Anda masih login, pastikan logout untuk login akun lain.');
        }

        return view('pages.auth.login');
    }

    public function login(Request $request)
    {
        $this->ensureIsNotRateLimited($request);

        $credentials = $request->validate(
            [
                'email' => ['required', 'string', 'max:255'],
                'password' => ['required', 'string', 'min:3'],
            ],
            [
                'email.required' => 'Email/Employee ID wajib diisi.',
                'email.max' => 'Email/Employee ID maksimal 255 karakter.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 3 karakter.',
            ],
        );

        $loginField = $credentials['email'];
        $password = $credentials['password'];
        
        $user = $this->findUserByLoginField($loginField);

        if (!$user) {
            RateLimiter::hit($this->throttleKey($request));
            return back()->with('error', 'Email/Employee ID atau password salah. Silakan coba lagi.');
        }

        if (!$user->is_active) {
            return back()->with('error', 'Akun Anda tidak aktif. Silakan hubungi admin.');
        }

        $remember = $request->boolean('remember-me');

        if (Auth::attempt(['email' => $user->email, 'password' => $password], $remember)) {
            $request->session()->regenerate();
            $user->updateLoginInfo();
            RateLimiter::clear($this->throttleKey($request));
            
            // Set default active company
            $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
            if ($isExcludedRole) {
                $companies = \App\Models\Company::all();
            } else {
                $companies = $user->companies()->get();
            }
            
            if ($companies->count() > 1) {
                session(['active_company_id' => 'all']);
            } elseif ($companies->count() == 1) {
                session(['active_company_id' => $companies->first()->id]);
            }

            return redirect()->intended('/portal/home')->with('success', 'Login berhasil! Selamat datang kembali.');
        }

        RateLimiter::hit($this->throttleKey($request));

        return back()->with('error', 'Email/Employee ID atau password salah. Silakan coba lagi.');
    }

    protected function findUserByLoginField($loginField)
    {
        $user = User::where('email', $loginField)->first();
        
        if ($user) {
            return $user;
        }

        $employee = \App\Models\Employee::where('employee_id', $loginField)->first();
        
        if ($employee && $employee->email) {
            $user = User::where('email', $employee->email)->first();
            
            if ($user) {
                return $user;
            }
        }

        return null;
    }

    protected function ensureIsNotRateLimited(Request $request)
    {
        $maxAttempts = 5;

        if (RateLimiter::tooManyAttempts($this->throttleKey($request), $maxAttempts)) {
            $seconds = RateLimiter::availableIn($this->throttleKey($request));
            $minutes = ceil($seconds / 60);

            return back()
                ->with('warning', "Terlalu banyak percobaan login. Tunggu {$minutes} menit sebelum mencoba lagi.")
                ->onlyInput('email');
        }
    }

    protected function throttleKey(Request $request)
    {
        return strtolower($request->input('email')) . '|' . $request->ip();
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            $user = User::where('email', $googleUser->getEmail())->first();

            if (!$user) {
                $user = User::create([
                    'id' => (string) Str::uuid(),
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'password' => Hash::make('R4ycorp123'),
                    'avatar' => $googleUser->getAvatar(),
                    'email_verified_at' => now(),
                    'is_active' => false,
                ]);
            }

            if (!$user->is_active) {
                return redirect('/pending')->with('error', 'Akun Anda belum aktif. Silakan hubungi admin.');
            }

            $user->updateLoginInfo(); 
            Auth::login($user);

            return redirect("/portal/home")->with('success', 'Selamat datang kembali, ' . $user->name . '!');
        } catch (\Exception $e) {
            return redirect('/')->with('error', 'Gagal login dengan Google: ' . $e->getMessage());
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/portal/login')->with('success', 'Anda telah logout dari sistem.');
    }
}