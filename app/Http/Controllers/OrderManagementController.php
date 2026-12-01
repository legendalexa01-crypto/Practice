<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderManagementController extends Controller
{
    /**
     * Список заказов (дата заказа, ФИО клиента, статус, итоговая сумма).
     * Доступно менеджеру и администратору.
     */
    public function index(Request $request): View
    {
        $query = Order::query()->with('user');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_last_name', 'ILIKE', "%{$search}%")
                  ->orWhere('customer_first_name', 'ILIKE', "%{$search}%")
                  ->orWhere('customer_middle_name', 'ILIKE', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $orders = $query->latest('order_date')->paginate(15)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    /**
     * Просмотр состава конкретного заказа.
     * Доступно менеджеру и администратору.
     */
    public function show(Order $order): View
    {
        $order->load([
            'user',
            'items.productItem.product.manufacturer',
            'items.productItem.size',
        ]);

        return view('orders.show', compact('order'));
    }

    /**
     * Форма добавления нового заказа (менеджер и администратор).
     */
    public function create(): View
    {
        $productItems = ProductItem::with(['product', 'size'])
            ->where('quantity', '>', 0)
            ->get();

        $clients = User::orderBy('last_name')->orderBy('first_name')->get();

        return view('orders.create', compact('productItems', 'clients'));
    }

    /**
     * Сохранение нового заказа с проверкой и списанием остатков.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id'                   => ['nullable', 'integer', 'exists:users,id'],
            'order_date'                => ['nullable', 'date'],
            'customer_last_name'        => ['required', 'string', 'max:100'],
            'customer_first_name'       => ['required', 'string', 'max:100'],
            'customer_middle_name'      => ['nullable', 'string', 'max:100'],
            'items'                     => ['required', 'array', 'min:1'],
            'items.*.product_item_id'   => ['required', 'integer', 'exists:product_items,id'],
            'items.*.quantity'          => ['required', 'integer', 'min:1'],
        ]);

        $order = DB::transaction(function () use ($validated) {
            $totalAmount = 0;
            $preparedItems = [];

            // Объединяем дубликаты одной и той же товарной позиции, если переданы в форме
            $grouped = [];
            foreach ($validated['items'] as $row) {
                $id = (int) $row['product_item_id'];
                $grouped[$id] = ($grouped[$id] ?? 0) + (int) $row['quantity'];
            }

            foreach ($grouped as $productItemId => $qty) {
                $productItem = ProductItem::with('product')
                    ->lockForUpdate()
                    ->findOrFail($productItemId);

                if ($qty > $productItem->quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Недостаточно «{$productItem->product->name}» (доступно: {$productItem->quantity} шт.).",
                    ]);
                }

                $unitPrice = (float) $productItem->product->price;
                $totalAmount += $unitPrice * $qty;

                $preparedItems[] = [
                    'product_item' => $productItem,
                    'quantity'     => $qty,
                    'unit_price'   => $unitPrice,
                ];
            }

            $order = Order::create([
                'user_id'              => $validated['user_id'] ?? null,
                'order_date'           => $validated['order_date'] ?? now(),
                'customer_last_name'   => $validated['customer_last_name'],
                'customer_first_name'  => $validated['customer_first_name'],
                'customer_middle_name' => $validated['customer_middle_name'] ?? null,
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

            return $order;
        });

        return redirect()->route('orders.show', $order)->with('status', 'Заказ успешно создан.');
    }

    /**
     * Форма редактирования заказа (только администратор).
     */
    public function edit(Order $order): View
    {
        $order->load(['items.productItem.product', 'items.productItem.size']);

        $productItems = ProductItem::with(['product', 'size'])->get();
        $clients = User::orderBy('last_name')->orderBy('first_name')->get();

        return view('orders.edit', compact('order', 'productItems', 'clients'));
    }

    /**
     * Обновление заказа (только администратор):
     * обновляет ФИО, дату, статус и состав заказа с пересчётом остатков и суммы.
     */
    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'user_id'                   => ['nullable', 'integer', 'exists:users,id'],
            'order_date'                => ['required', 'date'],
            'customer_last_name'        => ['required', 'string', 'max:100'],
            'customer_first_name'       => ['required', 'string', 'max:100'],
            'customer_middle_name'      => ['nullable', 'string', 'max:100'],
            'status'                    => ['required', Rule::in([
                Order::STATUS_NEW,
                Order::STATUS_PROCESSING,
                Order::STATUS_COMPLETED,
                Order::STATUS_CANCELLED,
            ])],
            'items'                     => ['required', 'array', 'min:1'],
            'items.*.product_item_id'   => ['required', 'integer', 'exists:product_items,id'],
            'items.*.quantity'          => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            $order->load('items');
            $wasCancelled = $order->status === Order::STATUS_CANCELLED;
            $willBeCancelled = $validated['status'] === Order::STATUS_CANCELLED;

            // 1. Возвращаем старые остатки на склад, если заказ не был отменён
            if (! $wasCancelled) {
                foreach ($order->items as $oldItem) {
                    ProductItem::where('id', $oldItem->product_item_id)
                        ->lockForUpdate()
                        ->increment('quantity', $oldItem->quantity);
                }
            }

            // 2. Удаляем старые позиции и формируем новые
            $order->items()->delete();

            $grouped = [];
            foreach ($validated['items'] as $row) {
                $id = (int) $row['product_item_id'];
                $grouped[$id] = ($grouped[$id] ?? 0) + (int) $row['quantity'];
            }

            $totalAmount = 0;

            foreach ($grouped as $productItemId => $qty) {
                $productItem = ProductItem::with('product')
                    ->lockForUpdate()
                    ->findOrFail($productItemId);

                if (! $willBeCancelled && $qty > $productItem->quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Недостаточно «{$productItem->product->name}» (доступно: {$productItem->quantity} шт.).",
                    ]);
                }

                $unitPrice = (float) $productItem->product->price;
                $totalAmount += $unitPrice * $qty;

                OrderItem::create([
                    'order_id'        => $order->id,
                    'product_item_id' => $productItem->id,
                    'quantity'        => $qty,
                    'unit_price'      => $unitPrice,
                ]);

                if (! $willBeCancelled) {
                    $productItem->decrement('quantity', $qty);
                }
            }

            $order->update([
                'user_id'              => $validated['user_id'] ?? null,
                'order_date'           => $validated['order_date'],
                'customer_last_name'   => $validated['customer_last_name'],
                'customer_first_name'  => $validated['customer_first_name'],
                'customer_middle_name' => $validated['customer_middle_name'] ?? null,
                'status'               => $validated['status'],
                'total_amount'         => $totalAmount,
            ]);
        });

        return redirect()->route('orders.show', $order)->with('status', 'Заказ успешно обновлён.');
    }

    /**
     * Удаление заказа (менеджер и администратор) с возвратом остатков на склад.
     */
    public function destroy(Order $order): RedirectResponse
    {
        DB::transaction(function () use ($order) {
            $order->load('items');

            if ($order->status !== Order::STATUS_CANCELLED) {
                foreach ($order->items as $item) {
                    ProductItem::where('id', $item->product_item_id)
                        ->lockForUpdate()
                        ->increment('quantity', $item->quantity);
                }
            }

            $order->delete();
        });

        return redirect()->route('orders.index')->with('status', 'Заказ удалён.');
    }
}
