<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    /**
     * Добавление товарной позиции (модель + размер) в корзину профиля.
     */
    public function add(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_item_id' => ['required', 'integer', 'exists:product_items,id'],
            'quantity'        => ['required', 'integer', 'min:1'],
        ]);

        $productItem = ProductItem::with('product', 'size')->findOrFail($validated['product_item_id']);

        $existing = CartItem::where('user_id', Auth::id())
            ->where('product_item_id', $productItem->id)
            ->first();

        $newQuantity = ($existing?->quantity ?? 0) + $validated['quantity'];

        if ($newQuantity > $productItem->quantity) {
            return back()->withErrors([
                'quantity' => "Недостаточно товара на складе. Доступно: {$productItem->quantity} шт.",
            ]);
        }

        CartItem::updateOrCreate(
            [
                'user_id'         => Auth::id(),
                'product_item_id' => $productItem->id,
            ],
            [
                'quantity' => $newQuantity,
            ]
        );

        return back()->with('status', 'Товарная позиция добавлена в ваш профиль.');
    }

    /**
     * Изменение количества товарной позиции в профиле.
     */
    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        if ($cartItem->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $productItem = $cartItem->productItem;

        if ($validated['quantity'] > $productItem->quantity) {
            return back()->withErrors([
                'quantity' => "Недостаточно товара на складе. Доступно: {$productItem->quantity} шт.",
            ]);
        }

        $cartItem->update(['quantity' => $validated['quantity']]);

        return back()->with('status', 'Количество обновлено.');
    }

    /**
     * Удаление товарной позиции из профиля.
     */
    public function remove(CartItem $cartItem): RedirectResponse
    {
        if ($cartItem->user_id !== Auth::id()) {
            abort(403);
        }

        $cartItem->delete();

        return back()->with('status', 'Позиция удалена из заказа.');
    }

    /**
     * Оформление заказа из корзины профиля (с транзакцией и блокировкой остатков).
     */
    public function checkout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $cartItems = CartItem::with('productItem.product')
            ->where('user_id', $user->id)
            ->get();

        if ($cartItems->isEmpty()) {
            return back()->withErrors(['cart' => 'Добавьте хотя бы одну пару обуви перед оформлением заказа.']);
        }

        DB::transaction(function () use ($user, $cartItems) {
            $totalAmount = 0;
            $preparedItems = [];

            foreach ($cartItems as $cartItem) {
                $productItem = ProductItem::with('product')
                    ->lockForUpdate()
                    ->findOrFail($cartItem->product_item_id);

                if ($cartItem->quantity > $productItem->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Недостаточно «{$productItem->product->name}» (доступно: {$productItem->quantity} шт.).",
                    ]);
                }

                $unitPrice = (float) $productItem->product->price;
                $totalAmount += $unitPrice * $cartItem->quantity;

                $preparedItems[] = [
                    'product_item' => $productItem,
                    'quantity'     => $cartItem->quantity,
                    'unit_price'   => $unitPrice,
                ];
            }

            $order = Order::create([
                'user_id'              => $user->id,
                'order_date'           => now(),
                'customer_last_name'   => $user->last_name,
                'customer_first_name'  => $user->first_name,
                'customer_middle_name' => $user->middle_name,
                'status'               => Order::STATUS_NEW,
                'total_amount'         => $totalAmount,
            ]);

            foreach ($preparedItems as $item) {
                OrderItem::create([
                    'order_id'        => $order->id,
                    'product_item_id' => $item['product_item']->id,
                    'quantity'        => $item['quantity'],
                    'unit_price'      => $item['unit_price'],
                ]);

                $item['product_item']->decrement('quantity', $item['quantity']);
            }

            CartItem::where('user_id', $user->id)->delete();
        });

        return redirect()->route('profile.show')->with('status', 'Заказ успешно оформлен!');
    }
}
