@extends('layouts.app')
@section('title', 'Редактирование заказа #' . $order->id)

@section('content')
<a href="{{ route('orders.index') }}" class="btn btn-link ps-0 mb-3">&larr; К списку заказов</a>
<h2>Редактирование заказа #{{ $order->id }}</h2>

<form method="POST" action="{{ route('orders.update', $order) }}" class="card card-body shadow-sm">
    @csrf
    @method('PUT')

    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <label class="form-label">Дата заказа *</label>
            <input type="datetime-local" name="order_date" value="{{ old('order_date', $order->order_date->format('Y-m-d\TH:i')) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Статус *</label>
            <select name="status" class="form-select" required>
                <option value="new" @selected($order->status === 'new')>Новый</option>
                <option value="processing" @selected($order->status === 'processing')>В обработке</option>
                <option value="completed" @selected($order->status === 'completed')>Выполнен</option>
                <option value="cancelled" @selected($order->status === 'cancelled')>Отменён</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Клиент</label>
            <select name="user_id" class="form-select">
                <option value="">— Без привязки —</option>
                @foreach($clients as $client)
                    <option value="{{ $client->id }}" @selected($order->user_id == $client->id)>{{ $client->full_name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <label class="form-label">Фамилия клиента *</label>
            <input type="text" name="customer_last_name" value="{{ old('customer_last_name', $order->customer_last_name) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Имя клиента *</label>
            <input type="text" name="customer_first_name" value="{{ old('customer_first_name', $order->customer_first_name) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Отчество клиента</label>
            <input type="text" name="customer_middle_name" value="{{ old('customer_middle_name', $order->customer_middle_name) }}" class="form-control">
        </div>
    </div>

    <h5>Позиции заказа</h5>
    <div id="itemsContainer">
        @foreach($order->items as $idx => $oi)
            <div class="row g-2 mb-2 item-row">
                <div class="col-md-7">
                    <select name="items[{{ $idx }}][product_item_id]" class="form-select" required>
                        @foreach($productItems as $pi)
                            <option value="{{ $pi->id }}" @selected($oi->product_item_id == $pi->id)>
                                {{ $pi->product->name }} — размер {{ $pi->size->value }} (остаток: {{ $pi->quantity }}, {{ number_format($pi->product->price, 2, ',', ' ') }} ₽)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="number" name="items[{{ $idx }}][quantity]" value="{{ $oi->quantity }}" min="1" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-outline-danger w-100 remove-row">Удалить</button>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mb-3">
        <button type="button" id="addRowBtn" class="btn btn-outline-secondary btn-sm">+ Добавить позицию</button>
    </div>

    <button type="submit" class="btn btn-primary">Сохранить изменения</button>
</form>

@push('scripts')
<script>
    let rowIndex = {{ $order->items->count() }};
    document.getElementById('addRowBtn').addEventListener('click', function () {
        const container = document.getElementById('itemsContainer');
        const firstRow = container.querySelector('.item-row').cloneNode(true);
        firstRow.querySelector('select').name = `items[${rowIndex}][product_item_id]`;
        const qtyInput = firstRow.querySelector('input');
        qtyInput.name = `items[${rowIndex}][quantity]`;
        qtyInput.value = 1;
        container.appendChild(firstRow);
        rowIndex++;
    });

    document.getElementById('itemsContainer').addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-row')) {
            const rows = document.querySelectorAll('.item-row');
            if (rows.length > 1) e.target.closest('.item-row').remove();
        }
    });
</script>
@endpush
@endsection
