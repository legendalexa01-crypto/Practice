<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Товарная позиция = сочетание модели (product) и размера (size) + остаток
        Schema::create('product_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();
            $table->foreignId('size_id')
                ->constrained('sizes')
                ->restrictOnDelete();

            $table->integer('quantity')->default(0); // Доступное для заказа количество
            $table->string('sku', 100)->nullable()->unique();
            $table->timestamps();

            $table->unique(['product_id', 'size_id'], 'product_items_model_size_unique');
        });

        DB::statement('ALTER TABLE product_items ADD CONSTRAINT product_items_quantity_non_negative CHECK (quantity >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_items');
    }
};
