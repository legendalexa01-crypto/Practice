<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\Size;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $shoes = Category::updateOrCreate(
            ['slug' => 'shoes'],
            ['name' => 'Обувь', 'parent_id' => null]
        );

        $sneakers = Category::updateOrCreate(
            ['slug' => 'sneakers'],
            ['name' => 'Кроссовки', 'parent_id' => $shoes->id]
        );

        $boots = Category::updateOrCreate(
            ['slug' => 'boots'],
            ['name' => 'Ботинки', 'parent_id' => $shoes->id]
        );

        $accessories = Category::updateOrCreate(
            ['slug' => 'accessories'],
            ['name' => 'Аксессуары', 'parent_id' => null]
        );

        $m1 = Manufacturer::updateOrCreate(
            ['name' => 'Скороход'],
            ['country' => 'Россия']
        );

        $m2 = Manufacturer::updateOrCreate(
            ['name' => 'StepMaster'],
            ['country' => 'Беларусь']
        );

        $sizeIds = [];
        foreach (range(36, 44) as $index => $val) {
            $size = Size::updateOrCreate(
                ['value' => (string) $val],
                ['type' => 'shoe', 'sort_order' => $index + 1]
            );
            $sizeIds[$val] = $size->id;
        }

        $p1 = Product::updateOrCreate(
            ['slug' => 'krossovki-gorodskie-air'],
            [
                'category_id'     => $shoes->id,
                'subcategory_id'  => $sneakers->id,
                'manufacturer_id' => $m1->id,
                'name'            => 'Кроссовки городские Air',
                'image_path'      => 'images/products/sneakers-air.jpg',
                'composition'     => 'Натуральная кожа, текстиль, подошва ЭВА',
                'description'     => 'Лёгкие повседневные кроссовки для города.',
                'price'           => 5490.00,
                'is_active'       => true,
            ]
        );

        $p2 = Product::updateOrCreate(
            ['slug' => 'botinki-zimnie-nord'],
            [
                'category_id'     => $shoes->id,
                'subcategory_id'  => $boots->id,
                'manufacturer_id' => $m2->id,
                'name'            => 'Ботинки зимние Nord',
                'image_path'      => 'images/products/boots-nord.jpg',
                'composition'     => 'Натуральный нубук, натуральный мех, ТЭП-подошва',
                'description'     => 'Тёплые зимние ботинки с противоскользящей подошвой.',
                'price'           => 8990.00,
                'is_active'       => true,
            ]
        );

        foreach ([38 => 5, 39 => 8, 40 => 4, 41 => 6, 42 => 3] as $sizeVal => $qty) {
            ProductItem::updateOrCreate(
                ['product_id' => $p1->id, 'size_id' => $sizeIds[$sizeVal]],
                ['quantity' => $qty, 'sku' => "AIR-{$sizeVal}"]
            );
        }

        foreach ([40 => 4, 41 => 7, 42 => 5, 43 => 2] as $sizeVal => $qty) {
            ProductItem::updateOrCreate(
                ['product_id' => $p2->id, 'size_id' => $sizeIds[$sizeVal]],
                ['quantity' => $qty, 'sku' => "NORD-{$sizeVal}"]
            );
        }
    }
}
