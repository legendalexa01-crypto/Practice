@extends('layouts.app')
@section('title', 'Заказ #' . $order->id)

@section('content')
<a href="{{ route('orders.index') }}" class="btn btn-link ps-0 mb-3">&larr; К списку заказов</a>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Заказ #{{ $order->id }}</strong>
        <span class="badge bg-secondary">{{ $order->status }}</span>
    </div>
    <div class="card-body">
        <p><strong>Дата заказа:</strong> {{ $order->order_date->format('d.m.Y H:i') }}</p>
        <p><strong>ФИО клиента:</strong> {{ $order->customer_full_name }}</p>

        <h5 class="mt-4">Состав заказа</h5>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Модель</th>
                    <th>Размер</th>
                    <th>Количество</th>
                    <th>Цена за единицу (₽)</th>
                    <th>Сумма (₽)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>{{ $item->productItem->product->name }}</td>
                        <td>{{ $item->productItem->size->value }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ number_format($item->unit_price, 2, ',', ' ') }} ₽</td>
                        <td>{{ number_format($item->unit_price * $item->quantity, 2, ',', ' ') }} ₽</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="fs-5 fw-bold text-end">Итоговая сумма: {{ number_format($order->total_amount, 2, ',', ' ') }} ₽</div>
    </div>
</div>
@endsection
