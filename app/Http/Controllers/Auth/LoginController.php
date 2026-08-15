<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\LogSystemHelper;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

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
        if ($response = $this->ensureIsNotRateLimited($request)) {
            return $response;
        }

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
            
            $this->timedAuthenticate(null, $password);
            
            Log::channel('security')->warning('Login gagal - User tidak ditemukan', [
                'login_field' => $loginField,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toDateTimeString(),
            ]);
            
            LogSystemHelper::warning('security', 'Login gagal - User tidak ditemukan', [
                'login_field' => $loginField,
                'timestamp' => now()->toDateTimeString(),
            ]);
            
            return back()->with('error', 'Email/Employee ID atau password salah. Silakan coba lagi.');
        }

        if (!$user->is_active) {
            Log::channel('security')->warning('Login gagal - Akun tidak aktif', [
                'user_id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toDateTimeString(),
            ]);
            
            LogSystemHelper::warning('security', 'Login gagal - Akun tidak aktif', [
                'timestamp' => now()->toDateTimeString(),
            ], [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_name' => $user->name,
            ]);
            
            return back()->with('error', 'Akun Anda tidak aktif. Silakan hubungi admin.');
        }

        $remember = $request->boolean('remember-me');

        if (Auth::attempt(['email' => $user->email, 'password' => $password], $remember)) {
            $request->session()->regenerate();
            $user->updateLoginInfo();
            RateLimiter::clear($this->throttleKey($request));
            
            $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
            if ($isExcludedRole) {
                $companies = Company::all();
            } else {
                $companies = $user->companies()->get();
            }
            
            if ($companies->count() > 1) {
                session(['active_company_id' => 'all']);
            } elseif ($companies->count() == 1) {
                session(['active_company_id' => $companies->first()->id]);
            }

            Log::channel('auth')->info('Login berhasil', [
                'user_id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'remember_me' => $remember,
                'company_count' => $companies->count(),
                'active_company_id' => session('active_company_id'),
                'timestamp' => now()->toDateTimeString(),
            ]);

            // Send to Log System Global
            LogSystemHelper::info('auth', 'Login berhasil', [
                'remember_me' => $remember,
                'company_count' => $companies->count(),
                'active_company_id' => session('active_company_id'),
                'timestamp' => now()->toDateTimeString(),
            ], [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_name' => $user->name,
            ]);

            return redirect()->intended('/portal/home')->with('success', 'Login berhasil! Selamat datang kembali.');
        }

        RateLimiter::hit($this->throttleKey($request));
        
        Log::channel('security')->warning('Login gagal - Password salah', [
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now()->toDateTimeString(),
        ]);

        // Send to Log System Global
        LogSystemHelper::warning('security', 'Login gagal - Password salah', [
            'timestamp' => now()->toDateTimeString(),
        ], [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'user_name' => $user->name,
        ]);

        return back()->with('error', 'Email/Employee ID atau password salah. Silakan coba lagi.');
    }

    protected function findUserByLoginField($loginField)
    {
        $user = User::where('email', $loginField)->first();
        
        if ($user) {
            return $user;
        }

        $employee = Employee::where('employee_id', $loginField)->first();
        
        if ($employee && $employee->email) {
            $user = User::where('email', $employee->email)->first();
            
            if ($user) {
                return $user;
            }
        }

        return null;
    }

    protected function timedAuthenticate(?User $user, string $password): bool
    {
        if (!$user) {
            Hash::check($password, Hash::make('fake_hash_for_timing_protection'));
            return false;
        }

        return Hash::check($password, $user->password);
    }

    protected function ensureIsNotRateLimited(Request $request)
    {
        $maxAttempts = 5;

        if (RateLimiter::tooManyAttempts($this->throttleKey($request), $maxAttempts)) {
            $seconds = RateLimiter::availableIn($this->throttleKey($request));
            $minutes = ceil($seconds / 60);

            // Log rate limit hit
            Log::channel('security')->error('Rate limit tercapai - Terlalu banyak percobaan login', [
                'login_field' => $request->input('email'),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'attempts' => $maxAttempts,
                'wait_minutes' => $minutes,
                'timestamp' => now()->toDateTimeString(),
            ]);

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
                
                Log::channel('auth')->info('User baru terdaftar via Google OAuth', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'name' => $user->name,
                    'is_active' => false,
                    'timestamp' => now()->toDateTimeString(),
                ]);
            }

            if (!$user->is_active) {
                Log::channel('security')->warning('Login Google gagal - Akun tidak aktif', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'name' => $user->name,
                    'timestamp' => now()->toDateTimeString(),
                ]);
                
                return redirect('/pending')->with('error', 'Akun Anda belum aktif. Silakan hubungi admin.');
            }

            $user->updateLoginInfo(); 
            Auth::login($user);

            Log::channel('auth')->info('Login Google berhasil', [
                'user_id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'login_method' => 'Google OAuth',
                'timestamp' => now()->toDateTimeString(),
            ]);

            // Send to Log System Global
            LogSystemHelper::info('auth', 'Login Google berhasil', [
                'login_method' => 'Google OAuth',
                'timestamp' => now()->toDateTimeString(),
            ], [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_name' => $user->name,
            ]);

            return redirect("/portal/home")->with('success', 'Selamat datang kembali, ' . $user->name . '!');
        } catch (\Exception $e) {
            Log::channel('security')->error('Login Google gagal - Exception', [
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
                'timestamp' => now()->toDateTimeString(),
            ]);
            
            return redirect('/')->with('error', 'Gagal login dengan Google. Silakan coba lagi atau hubungi admin.');
        }
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        
        if ($user) {
            Log::channel('auth')->info('Logout berhasil', [
                'user_id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toDateTimeString(),
            ]);

            // Send to Log System Global
            LogSystemHelper::info('auth', 'Logout berhasil', [
                'timestamp' => now()->toDateTimeString(),
            ], [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_name' => $user->name,
            ]);
        }
        
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/portal/login')->with('success', 'Anda telah logout dari sistem.');
    }
}