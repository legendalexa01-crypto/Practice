@extends('layouts.app')
@section('title', 'Управление заказами — Чудо Обувь')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Список заказов</h2>
    <a href="{{ route('orders.create') }}" class="btn btn-success">+ Добавить заказ</a>
</div>

<form method="GET" action="{{ route('orders.index') }}" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Поиск по ФИО клиента...">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Все статусы</option>
            <option value="new" @selected(request('status') === 'new')>Новый</option>
            <option value="processing" @selected(request('status') === 'processing')>В обработке</option>
            <option value="completed" @selected(request('status') === 'completed')>Выполнен</option>
            <option value="cancelled" @selected(request('status') === 'cancelled')>Отменён</option>
        </select>
    </div>
    <div class="col-md-3">
        <button type="submit" class="btn btn-primary">Найти</button>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Сбросить</a>
    </div>
</form>

<table class="table table-bordered bg-white shadow-sm align-middle">
    <thead>
        <tr>
            <th>#</th>
            <th>Дата заказа</th>
            <th>ФИО клиента</th>
            <th>Статус</th>
            <th>Итого (₽)</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        @forelse($orders as $order)
            <tr>
                <td>{{ $order->id }}</td>
                <td>{{ $order->order_date->format('d.m.Y H:i') }}</td>
                <td>{{ $order->customer_full_name }}</td>
                <td><span class="badge bg-secondary">{{ $order->status }}</span></td>
                <td>{{ number_format($order->total_amount, 2, ',', ' ') }} ₽</td>
                <td class="d-flex gap-1">
                    <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary">Состав</a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-outline-warning">Редактировать</a>
                    @endif
                    <form method="POST" action="{{ route('orders.destroy', $order) }}" onsubmit="return confirm('Удалить заказ #{{ $order->id }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Удалить</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted">Заказы не найдены.</td></tr>
        @endforelse
    </tbody>
</table>

{{ $orders->links('pagination::bootstrap-5') }}
@endsection
