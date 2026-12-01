<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Профиль пользователя: личные данные, корзина и история заказов.
     */
    public function show(): View
    {
        $user = Auth::user()->load([
            'role',
            'cartItems.productItem.product',
            'cartItems.productItem.size',
            'orders' => fn ($q) => $q->with([
                'items.productItem.product',
                'items.productItem.size',
            ])->latest('order_date'),
        ]);

        return view('profile.show', compact('user'));
    }

    /**
     * Редактирование личных данных (ФИО, логин, телефон, email).
     */
    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'login'       => ['required', 'string', 'max:100', Rule::unique('users', 'login')->ignore($user->id)],
            'last_name'   => ['required', 'string', 'max:100'],
            'first_name'  => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'phone'       => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
            'email'       => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update($validated);

        return back()->with('status', 'Данные профиля успешно обновлены.');
    }

    /**
     * Изменение пароля в профиле.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        return back()->with('status', 'Пароль успешно изменён.');
    }
}
