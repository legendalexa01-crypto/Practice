@extends('layouts.app')
@section('title', $product->name . ' — Чудо Обувь')

@section('content')
<a href="{{ route('catalog.index') }}" class="btn btn-link ps-0 mb-3">&larr; Вернуться в каталог</a>

<div class="row g-4">
    <div class="col-md-5">
        <img src="{{ asset($product->image_path) }}" class="img-fluid rounded shadow-sm" alt="{{ $product->name }}" onerror="this.src='https://placehold.co/600x400?text=Чудо+Обувь'">
    </div>
    <div class="col-md-7">
        <div class="text-muted mb-1">
            {{ $product->category->name ?? '' }}
            @if($product->subcategory) / {{ $product->subcategory->name }} @endif
            • Производство: {{ $product->manufacturer->name ?? '' }} ({{ $product->manufacturer->country ?? '—' }})
        </div>
        <h2>{{ $product->name }}</h2>
        <p class="fs-3 fw-bold text-primary">{{ number_format($product->price, 2, ',', ' ') }} ₽</p>

        @if($product->composition)
            <p><strong>Состав:</strong> {{ $product->composition }}</p>
        @endif
        @if($product->description)
            <p><strong>Описание:</strong> {{ $product->description }}</p>
        @endif

        <h5 class="mt-4">Размерный ряд и наличие</h5>
        <table class="table table-bordered table-sm w-auto">
            <thead><tr><th>Размер</th><th>Доступно (шт.)</th></tr></thead>
            <tbody>
                @foreach($product->items as $item)
                    <tr>
                        <td>{{ $item->size->value }}</td>
                        <td>{{ $item->quantity }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @auth
            @php $availableItems = $product->items->where('quantity', '>', 0); @endphp
            @if($availableItems->isNotEmpty())
                <form method="POST" action="{{ route('cart.add') }}" class="row g-2 align-items-end mt-3">
                    @csrf
                    <div class="col-md-5">
                        <label class="form-label">Выберите размер</label>
                        <select name="product_item_id" class="form-select" required>
                            @foreach($availableItems as $item)
                                <option value="{{ $item->id }}">Размер {{ $item->size->value }} (в наличии: {{ $item->quantity }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Количество</label>
                        <input type="number" name="quantity" value="1" min="1" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-success w-100">Добавить в заказ</button>
                    </div>
                </form>
            @else
                <div class="alert alert-warning mt-3">Товара нет в наличии.</div>
            @endif
        @else
            <div class="alert alert-info mt-3">
                <a href="{{ route('login') }}">Войдите в систему</a>, чтобы выбрать размер и оформить заказ.
            </div>
        @endauth
    </div>
</div>
@endsection
