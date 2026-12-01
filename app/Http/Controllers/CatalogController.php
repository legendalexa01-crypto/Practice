<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /**
     * Каталог товаров.
     * Неавторизованный пользователь видит базовый каталог.
     * Авторизованный пользователь, менеджер и администратор имеют доступ к фильтрации, сортировке и поиску.
     */
    public function index(Request $request): View
    {
        $query = Product::query()
            ->with(['category', 'subcategory', 'manufacturer', 'items.size'])
            ->where('is_active', true);

        $canFilter = Auth::check();

        if ($canFilter) {
            // Поиск по наименованию, описанию или составу (ILIKE для PostgreSQL)
            if ($search = trim((string) $request->input('search'))) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ILIKE', "%{$search}%")
                      ->orWhere('description', 'ILIKE', "%{$search}%")
                      ->orWhere('composition', 'ILIKE', "%{$search}%");
                });
            }

            // Фильтр по категории
            if ($categoryId = $request->integer('category_id')) {
                $query->where('category_id', $categoryId);
            }

            // Фильтр по подкатегории
            if ($subcategoryId = $request->integer('subcategory_id')) {
                $query->where('subcategory_id', $subcategoryId);
            }

            // Фильтр по производителю
            if ($manufacturerId = $request->integer('manufacturer_id')) {
                $query->where('manufacturer_id', $manufacturerId);
            }

            // Фильтр по доступному размеру
            if ($sizeId = $request->integer('size_id')) {
                $query->whereHas('items', function ($q) use ($sizeId) {
                    $q->where('size_id', $sizeId)->where('quantity', '>', 0);
                });
            }

            // Фильтр по цене (в рублях)
            if ($request->filled('price_from')) {
                $query->where('price', '>=', (float) $request->input('price_from'));
            }
            if ($request->filled('price_to')) {
                $query->where('price', '<=', (float) $request->input('price_to'));
            }

            // Только в наличии
            if ($request->boolean('in_stock')) {
                $query->whereHas('items', fn ($q) => $q->where('quantity', '>', 0));
            }

            // Сортировка
            match ($request->input('sort')) {
                'price_asc'  => $query->orderBy('price', 'asc'),
                'price_desc' => $query->orderBy('price', 'desc'),
                'name_asc'   => $query->orderBy('name', 'asc'),
                default      => $query->latest('id'),
            };
        } else {
            $query->latest('id');
        }

        $products = $query->paginate(12)->withQueryString();

        return view('catalog.index', [
            'products'      => $products,
            'canFilter'     => $canFilter,
            'categories'    => Category::whereNull('parent_id')->with('children')->get(),
            'manufacturers' => Manufacturer::orderBy('name')->get(),
            'sizes'         => Size::orderBy('sort_order')->get(),
        ]);
    }

    /**
     * Карточка конкретной модели обуви с доступными размерами и количеством.
     */
    public function show(Product $product): View
    {
        $product->load([
            'category',
            'subcategory',
            'manufacturer',
            'items' => fn ($q) => $q->join('sizes', 'product_items.size_id', '=', 'sizes.id')
                ->orderBy('sizes.sort_order')
                ->select('product_items.*')
                ->with('size'),
        ]);

        return view('catalog.show', compact('product'));
    }
}
