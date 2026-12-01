<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('order_date')->useCurrent(); // Дата заказа

            // ФИО клиента (фиксируется в заказе для отображения и при создании менеджером)
            $table->string('customer_last_name', 100);
            $table->string('customer_first_name', 100);
            $table->string('customer_middle_name', 100)->nullable();

            $table->string('status', 50)->default('new'); // new, processing, completed, cancelled
            $table->decimal('total_amount', 12, 2)->default(0); // Итоговая сумма по заказу в рублях
            $table->timestamps();

            $table->index('order_date');
            $table->index('status');
            $table->index(['customer_last_name', 'customer_first_name'], 'orders_customer_name_index');
        });

        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_total_non_negative CHECK (total_amount >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
