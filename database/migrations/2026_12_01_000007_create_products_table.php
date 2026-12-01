<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();
            $table->foreignId('subcategory_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();
            $table->foreignId('manufacturer_id')
                ->constrained('manufacturers')
                ->restrictOnDelete();

            $table->string('name', 255);              // Наименование модели
            $table->string('slug', 255)->unique();
            $table->string('image_path', 500);        // Изображение модели
            $table->text('composition')->nullable();  // Состав
            $table->text('description')->nullable();  // Описание
            $table->decimal('price', 10, 2);          // Цена в рублях
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category_id', 'subcategory_id']);
            $table->index('price');
            $table->index('name');
        });

        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_non_negative CHECK (price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
