<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Размерный ряд (поддерживает размеры обуви и в будущем аксессуаров)
        Schema::create('sizes', function (Blueprint $table) {
            $table->id();
            $table->string('value', 30)->unique(); // Например: 36, 37, 42, One Size
            $table->string('type', 30)->default('shoe'); // shoe, accessory
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['type', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sizes');
    }
};
