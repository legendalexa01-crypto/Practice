<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Вход по логину, номеру телефона или email + пароль.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string'],
            'password'   => ['required', 'string'],
        ], [
            'identifier.required' => 'Введите логин, телефон или email.',
            'password.required'   => 'Введите пароль.',
        ]);

        $identifier = trim($credentials['identifier']);

        $user = User::with('role')
            ->where('login', $identifier)
            ->orWhere('phone', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['identifier' => 'Неверный логин/телефон/email или пароль.'])
                ->onlyInput('identifier');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('catalog.index'));
    }

    public function showRegisterForm(): View
    {
        return view('auth.register');
    }

    /**
     * Регистрация нового покупателя (роль user).
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login'       => ['required', 'string', 'max:100', 'unique:users,login'],
            'last_name'   => ['required', 'string', 'max:100'],
            'first_name'  => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'phone'       => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'email'       => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password'    => ['required', 'confirmed', Password::min(8)],
        ]);

        $userRole = Role::where('slug', Role::USER)->firstOrFail();

        $user = User::create([
            'role_id'     => $userRole->id,
            'login'       => $validated['login'],
            'last_name'   => $validated['last_name'],
            'first_name'  => $validated['first_name'],
            'middle_name' => $validated['middle_name'] ?? null,
            'phone'       => $validated['phone'] ?? null,
            'email'       => $validated['email'] ?? null,
            'password'    => $validated['password'], // хешируется автоматически через cast 'hashed'
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('catalog.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('catalog.index');
    }
}
