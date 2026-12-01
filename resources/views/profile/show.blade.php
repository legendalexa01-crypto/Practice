@extends('layouts.app')
@section('title', 'Профиль — Чудо Обувь')

@section('content')
<div class="row g-4">
    <div class="col-md-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header fw-bold">Мои данные</div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-2">
                        <label class="form-label">Логин</label>
                        <input type="text" name="login" value="{{ old('login', $user->login) }}" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Фамилия</label>
                        <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Имя</label>
                        <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Отчество</label>
                        <input type="text" name="middle_name" value="{{ old('middle_name', $user->middle_name) }}" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Телефон</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Сохранить данные</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-bold">Смена пароля</div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-2">
                        <label class="form-label">Текущий пароль</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Новый пароль</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Повторите пароль</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-outline-secondary w-100">Обновить пароль</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card shadow-sm mb-4">
            <div class="card-header fw-bold">Текущий заказ (корзина)</div>
            <div class="card-body">
                @if($user->cartItems->isEmpty())
                    <p class="text-muted mb-0">Корзина пуста. Выберите обувь в <a href="{{ route('catalog.index') }}">каталоге</a>.</p>
                @else
                    @php $cartTotal = 0; @endphp
                    <table class="table align-middle">
                        <thead>
                            <tr><th>Модель</th><th>Размер</th><th>Цена</th><th>Кол-во</th><th></th></tr>
                        </thead>
                        <tbody>
                        @foreach($user->cartItems as $item)
                            @php
                                $price = $item->productItem->product->price;
                                $cartTotal += $price * $item->quantity;
                            @endphp
                            <tr>
                                <td>{{ $item->productItem->product->name }}</td>
                                <td>{{ $item->productItem->size->value }}</td>
                                <td>{{ number_format($price, 2, ',', ' ') }} ₽</td>
                                <td>
                                    <form method="POST" action="{{ route('cart.update', $item) }}" class="d-flex gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $item->productItem->quantity }}" class="form-control form-control-sm" style="width: 70px;">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Ок</button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('cart.remove', $item) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">&times;</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-5 fw-bold">Итого: {{ number_format($cartTotal, 2, ',', ' ') }} ₽</span>
                        <form method="POST" action="{{ route('cart.checkout') }}">
                            @csrf
                            <button type="submit" class="btn btn-success">Оформить заказ</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-bold">История заказов</div>
            <div class="card-body">
                @forelse($user->orders as $order)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between">
                            <strong>Заказ #{{ $order->id }} от {{ $order->order_date->format('d.m.Y H:i') }}</strong>
                            <span class="badge bg-info text-dark">{{ $order->status }}</span>
                        </div>
                        <ul class="mt-2 mb-2 small">
                            @foreach($order->items as $oi)
                                <li>{{ $oi->productItem->product->name }} (размер {{ $oi->productItem->size->value }}) — {{ $oi->quantity }} шт. × {{ number_format($oi->unit_price, 2, ',', ' ') }} ₽</li>
                            @endforeach
                        </ul>
                        <div class="fw-bold">Сумма: {{ number_format($order->total_amount, 2, ',', ' ') }} ₽</div>
                    </div>
                @empty
                    <p class="text-muted mb-0">У вас пока нет оформленных заказов.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
