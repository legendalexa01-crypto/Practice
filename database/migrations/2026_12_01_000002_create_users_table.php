<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')
                ->constrained('roles')
                ->restrictOnDelete();

            // Поля для входа: логин, телефон или email + пароль
            $table->string('login', 100)->unique();
            $table->string('phone', 30)->nullable()->unique();
            $table->string('email', 255)->nullable()->unique();
            $table->string('password');

            // ФИО пользователя
            $table->string('last_name', 100);
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();

            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['last_name', 'first_name', 'middle_name'], 'users_fio_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
