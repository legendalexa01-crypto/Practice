@extends('layouts.app')
@section('title', 'Новый заказ — Чудо Обувь')

@section('content')
<a href="{{ route('orders.index') }}" class="btn btn-link ps-0 mb-3">&larr; К списку заказов</a>
<h2>Создание заказа</h2>

<form method="POST" action="{{ route('orders.store') }}" class="card card-body shadow-sm">
    @csrf
    <div class="mb-3">
        <label class="form-label">Клиент из базы (необязательно)</label>
        <select name="user_id" id="clientSelect" class="form-select">
            <option value="">— Ввести ФИО вручную —</option>
            @foreach($clients as $client)
                <option value="{{ $client->id }}"
                        data-last="{{ $client->last_name }}"
                        data-first="{{ $client->first_name }}"
                        data-middle="{{ $client->middle_name }}">
                    {{ $client->full_name }} ({{ $client->login }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <label class="form-label">Фамилия клиента *</label>
            <input type="text" name="customer_last_name" id="lastName" value="{{ old('customer_last_name') }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Имя клиента *</label>
            <input type="text" name="customer_first_name" id="firstName" value="{{ old('customer_first_name') }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Отчество клиента</label>
            <input type="text" name="customer_middle_name" id="middleName" value="{{ old('customer_middle_name') }}" class="form-control">
        </div>
    </div>

    <h5>Позиции заказа</h5>
    <div id="itemsContainer">
        <div class="row g-2 mb-2 item-row">
            <div class="col-md-7">
                <select name="items[0][product_item_id]" class="form-select" required>
                    @foreach($productItems as $pi)
                        <option value="{{ $pi->id }}">
                            {{ $pi->product->name }} — размер {{ $pi->size->value }} (остаток: {{ $pi->quantity }}, {{ number_format($pi->product->price, 2, ',', ' ') }} ₽)
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="number" name="items[0][quantity]" value="1" min="1" class="form-control" required>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-outline-danger w-100 remove-row">Удалить</button>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <button type="button" id="addRowBtn" class="btn btn-outline-secondary btn-sm">+ Добавить позицию</button>
    </div>

    <button type="submit" class="btn btn-success">Создать заказ</button>
</form>

@push('scripts')
<script>
    document.getElementById('clientSelect').addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (opt.value) {
            document.getElementById('lastName').value = opt.dataset.last || '';
            document.getElementById('firstName').value = opt.dataset.first || '';
            document.getElementById('middleName').value = opt.dataset.middle || '';
        }
    });

    let rowIndex = 1;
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
