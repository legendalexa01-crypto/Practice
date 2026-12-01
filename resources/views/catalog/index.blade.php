@extends('layouts.app')
@section('title', 'Каталог обуви — Чудо Обувь')

@section('content')
<h2 class="mb-3">Каталог обуви</h2>

@if($canFilter)
    <form method="GET" action="{{ route('catalog.index') }}" class="card card-body mb-4 shadow-sm">
        <div class="row g-2">
            <div class="col-md-3">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Поиск по названию, составу...">
            </div>
            <div class="col-md-2">
                <select name="category_id" class="form-select">
                    <option value="">Все категории</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="manufacturer_id" class="form-select">
                    <option value="">Производитель</option>
                    @foreach($manufacturers as $m)
                        <option value="{{ $m->id }}" @selected(request('manufacturer_id') == $m->id)>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="size_id" class="form-select">
                    <option value="">Любой размер</option>
                    @foreach($sizes as $size)
                        <option value="{{ $size->id }}" @selected(request('size_id') == $size->id)>{{ $size->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="sort" class="form-select">
                    <option value="">Сортировка: сначала новые</option>
                    <option value="price_asc" @selected(request('sort') === 'price_asc')>Цена: по возрастанию</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>Цена: по убыванию</option>
                    <option value="name_asc" @selected(request('sort') === 'name_asc')>По названию (А–Я)</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" name="price_from" value="{{ request('price_from') }}" class="form-control" placeholder="Цена от (₽)">
            </div>
            <div class="col-md-2">
                <input type="number" name="price_to" value="{{ request('price_to') }}" class="form-control" placeholder="Цена до (₽)">
            </div>
            <div class="col-md-3 d-flex align-items-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="inStock" @checked(request()->boolean('in_stock'))>
                    <label class="form-check-label" for="inStock">Только в наличии</label>
                </div>
            </div>
            <div class="col-md-5 text-end">
                <button type="submit" class="btn btn-primary">Применить</button>
                <a href="{{ route('catalog.index') }}" class="btn btn-outline-secondary">Сбросить</a>
            </div>
        </div>
    </form>
@else
    <div class="alert alert-info">
        <a href="{{ route('login') }}">Войдите</a> или <a href="{{ route('register') }}">зарегистрируйтесь</a>, чтобы пользоваться поиском, фильтрацией, сортировкой и оформлять заказы.
    </div>
@endif

<div class="row g-4">
    @forelse($products as $product)
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <img src="{{ asset($product->image_path) }}" class="card-img-top" alt="{{ $product->name }}" style="height: 220px; object-fit: cover;" onerror="this.src='https://placehold.co/600x400?text=Чудо+Обувь'">
                <div class="card-body d-flex flex-column">
                    <div class="small text-muted mb-1">
                        {{ $product->category->name ?? '' }}
                        @if($product->subcategory) / {{ $product->subcategory->name }} @endif
                        • {{ $product->manufacturer->name ?? '' }}
                    </div>
                    <h5 class="card-title">{{ $product->name }}</h5>
                    <p class="fw-bold fs-5 text-primary mt-auto">{{ number_format($product->price, 2, ',', ' ') }} ₽</p>
                    <div class="mb-3 small">
                        Доступные размеры:
                        @php $avail = $product->items->where('quantity', '>', 0); @endphp
                        @if($avail->isEmpty())
                            <span class="text-danger">нет в наличии</span>
                        @else
                            @foreach($avail as $item)
                                <span class="badge bg-secondary">{{ $item->size->value }} ({{ $item->quantity }})</span>
                            @endforeach
                        @endif
                    </div>
                    <a href="{{ route('catalog.show', $product->slug) }}" class="btn btn-outline-primary w-100">Подробнее / Выбрать размер</a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><p class="text-muted">Товары не найдены.</p></div>
    @endforelse
</div>

<div class="mt-4">
    {{ $products->links('pagination::bootstrap-5') }}
</div>
@endsection
