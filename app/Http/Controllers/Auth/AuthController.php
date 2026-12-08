<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Concerns\TenantContext;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'mobile' => ['required', 'digits_between:10,15'],
            'password' => ['required', 'string'],
        ], [], [
            'mobile' => 'mobile number',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt(['mobile' => $credentials['mobile'], 'password' => $credentials['password']], $remember)) {
            return back()
                ->withErrors(['mobile' => 'These credentials do not match our records.'])
                ->withInput($request->only('mobile'));
        }

        $user = Auth::user();

        if ($user->status === 'pending') {
            Auth::logout();

            return back()
                ->withErrors(['mobile' => 'Your account is awaiting approval from the society admin.'])
                ->withInput($request->only('mobile'));
        }

        if ($user->status === 'rejected') {
            Auth::logout();

            return back()
                ->withErrors(['mobile' => 'Your registration was not approved. Please contact the society office.'])
                ->withInput($request->only('mobile'));
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'mobile' => ['required', 'digits_between:10,15', Rule::unique('users', 'mobile')->where('tenant_id', TenantContext::id())],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->where('tenant_id', TenantContext::id())],
            'password' => ['required', 'confirmed', Password::min(6)],
            'house_no' => ['required', 'string', 'max:30'],
            'block' => ['nullable', 'string', 'max:30'],
            'members_count' => ['nullable', 'integer', 'min:1'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'mobile' => $validated['mobile'],
            'email' => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'resident',
            'house_no' => $validated['house_no'],
            'block' => $validated['block'] ?? null,
            'members_count' => $validated['members_count'] ?? null,
            'address' => $validated['address'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()->route('login')
            ->with('status', 'Registration submitted! Your account is pending approval by the society admin. You will be able to log in once approved.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
