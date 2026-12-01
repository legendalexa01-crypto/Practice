<?php

use App\Http\Controllers\OrderManagementController;
use Illuminate\Support\Facades\Route;

// Просмотр, создание и удаление заказов: Менеджер и Администратор
Route::middleware(['auth', 'role:manager,admin'])->prefix('manage/orders')->name('orders.')->group(function () {
    Route::get('/', [OrderManagementController::class, 'index'])->name('index');
    Route::get('/create', [OrderManagementController::class, 'create'])->name('create');
    Route::post('/', [OrderManagementController::class, 'store'])->name('store');
    Route::get('/{order}', [OrderManagementController::class, 'show'])->name('show');
    Route::delete('/{order}', [OrderManagementController::class, 'destroy'])->name('destroy');
});

// Редактирование заказа: ТОЛЬКО Администратор
Route::middleware(['auth', 'role:admin'])->prefix('manage/orders')->name('orders.')->group(function () {
    Route::get('/{order}/edit', [OrderManagementController::class, 'edit'])->name('edit');
    Route::put('/{order}', [OrderManagementController::class, 'update'])->name('update');
});
