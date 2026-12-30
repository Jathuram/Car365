<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $remember = $request->boolean('remember');
        if (!Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $user = Auth::user();
        if (!$user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Your account is deactivated. Please contact support.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        AuditService::log('login', 'auth', "User {$user->email} logged in.");

        if ($user->isStaff()) {
            return redirect()->intended(route('admin.dashboard'));
        }
        if ($user->isDriver()) {
            return redirect()->intended(route('driver.dashboard'));
        }
        return redirect()->intended(route('customer.dashboard'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:40'],
            'id_type' => ['required', 'in:nic,passport'],
            'id_number' => ['required', 'string', 'max:60', 'unique:customers,id_number'],
            'driving_licence_no' => ['nullable', 'string', 'max:60'],
            'licence_expiry' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:80'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($data) {
            $role = Role::where('slug', 'customer')->firstOrFail();

            $user = User::create([
                'role_id' => $role->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'is_active' => true,
            ]);

            Customer::create([
                'user_id' => $user->id,
                'customer_code' => NumberGenerator::next('CUS', 'customers', 'customer_code', false),
                'full_name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'id_type' => $data['id_type'],
                'id_number' => strtoupper($data['id_number']),
                'driving_licence_no' => $data['driving_licence_no'] ?? null,
                'licence_expiry' => $data['licence_expiry'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        AuditService::log('register', 'auth', "Customer {$user->email} registered.");

        return redirect()->route('customer.dashboard')->with('success', 'Welcome to ' . company_name() . '! Please upload your ID and driving licence documents to speed up pickup.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditService::log('logout', 'auth', 'User ' . Auth::user()->email . ' logged out.');
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $request->email)->first();
        if ($user) {
            $token = Str::random(60);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );
            $url = route('password.reset', ['token' => $token, 'email' => $user->email]);
            Log::info("[PASSWORD RESET] {$user->email} => {$url}");
            session()->flash('reset_preview_url', config('app.debug') ? $url : null);
        }
        return back()->with('success', 'If an account exists with that email, a password reset link has been generated (check application logs in local mode).');
    }

    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        if (!$record || !Hash::check($data['token'], $record->token)) {
            return back()->withErrors(['email' => 'Invalid or expired password reset token.']);
        }

        $user = User::where('email', $data['email'])->firstOrFail();
        $user->update(['password' => Hash::make($data['password'])]);
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

        AuditService::log('update', 'auth', "Password reset completed for {$user->email}");

        return redirect()->route('login')->with('success', 'Your password has been reset. You can now sign in.');
    }

    public function editProfile()
    {
        $user = Auth::user();
        $layout = $user->isStaff() ? 'layouts.admin' : 'layouts.app';
        return view('profile.edit', compact('user', 'layout'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);
        $user->update($data);
        if ($user->customer) {
            $user->customer->update(['full_name' => $data['name'], 'phone' => $data['phone'] ?? $user->customer->phone]);
        }
        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->update(['password' => Hash::make($data['password'])]);
        AuditService::log('update', 'auth', 'Password changed by ' . $request->user()->email);
        return back()->with('success', 'Password changed successfully.');
    }
}
