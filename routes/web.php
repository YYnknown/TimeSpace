<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\RoomController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\BoardGameController;
use App\Http\Controllers\PromoCodeController;
use App\Http\Controllers\VkBotController;
use App\Http\Controllers\Admin\MysteryShopperTaskAdminController;
use App\Http\Controllers\MysteryShopperTaskController;
use App\Http\Controllers\MysteryShopperReportController;
use App\Http\Controllers\RoomReviewController;
use App\Http\Controllers\Admin\RoomReviewAdminController;
use App\Http\Controllers\UserReviewController;

Route::post('/vk/callback', [VkBotController::class, 'handle']);
// Главная
Route::view('/', 'dashboard')->name('dashboard');
Route::view('/dashboard', 'dashboard')->name('dashboard');

// Профиль (только авторизованные)
Route::view('/profile', 'profile')
    ->middleware('auth')
    ->name('profile');

// Админка
Route::middleware(['auth', 'admin'])->group(function () {

    Route::get('/admin', fn() => view('admin.dashboard'))
        ->name('admin.dashboard');

    // Админ — просмотр всех бронирований
    Route::get('/admin/bookings', [OrderController::class, 'adminBookings'])
        ->name('admin.bookings');

    // Промокоды
    Route::get('/admin/promocodes', [PromoCodeController::class, 'index'])
        ->name('promocodes.index');
    Route::post('/admin/promocodes', [PromoCodeController::class, 'store'])
        ->name('promocodes.store');

    // Комнаты CRUD
    Route::get('/rooms/create', [RoomController::class, 'create'])->name('rooms.create');
    Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
    Route::get('/rooms/{id}/edit', [RoomController::class, 'edit'])->name('rooms.edit');
    Route::put('/rooms/{id}', [RoomController::class, 'update'])->name('rooms.update');
    Route::delete('/rooms/{id}', [RoomController::class, 'destroy'])->name('rooms.destroy');

    // Услуги CRUD
    Route::get('/menu/create', [MenuItemController::class, 'create'])->name('menu.create');
    Route::post('/menu', [MenuItemController::class, 'store'])->name('menu.store');
    Route::get('/menu/{id}/edit', [MenuItemController::class, 'edit'])->name('menu.edit');
    Route::put('/menu/{id}', [MenuItemController::class, 'update'])->name('menu.update');
    Route::delete('/menu/{id}', [MenuItemController::class, 'destroy'])->name('menu.destroy');

    // Категории CRUD
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Настольные игры CRUD
    Route::get('/board-games/create', [BoardGameController::class, 'create'])->name('board-games.create');
    Route::post('/board-games', [BoardGameController::class, 'store'])->name('board-games.store');
    Route::get('/board-games/{id}/edit', [BoardGameController::class, 'edit'])->name('board-games.edit');
    Route::put('/board-games/{id}', [BoardGameController::class, 'update'])->name('board-games.update');
    Route::delete('/board-games/{id}', [BoardGameController::class, 'destroy'])->name('board-games.destroy');

    // Тайный покупатель
    Route::get('/admin/mystery-shopper/tasks', [MysteryShopperTaskAdminController::class, 'index'])
        ->name('admin.mystery-shopper.tasks.index');
    Route::get('/admin/mystery-shopper/tasks/create', [MysteryShopperTaskAdminController::class, 'create'])
        ->name('admin.mystery-shopper.tasks.create');
    Route::post('/admin/mystery-shopper/tasks', [MysteryShopperTaskAdminController::class, 'store'])
        ->name('admin.mystery-shopper.tasks.store');
    Route::get('/admin/mystery-shopper/tasks/{task}', [MysteryShopperTaskAdminController::class, 'show'])
        ->name('admin.mystery-shopper.tasks.show');
    Route::post('/admin/mystery-shopper/tasks/{task}/cancel', [MysteryShopperTaskAdminController::class, 'cancel'])
        ->name('admin.mystery-shopper.tasks.cancel');
    Route::delete('/admin/mystery-shopper/tasks/{task}', [MysteryShopperTaskAdminController::class, 'destroy'])
        ->name('admin.mystery-shopper.tasks.destroy');

    // Отзывы
    Route::get('/admin/reviews', [RoomReviewAdminController::class, 'index'])
        ->name('admin.reviews.index');
});

// Rooms (комнаты)
Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/rooms/{id}', [RoomController::class, 'show'])->name('rooms.show');
Route::get('/rooms/{id}/availability', [RoomController::class, 'availability'])->name('rooms.availability');

// Отзывы по комнате
Route::get('/rooms/{room}/reviews', [RoomReviewController::class, 'index'])
    ->name('rooms.reviews.index');
Route::middleware('auth')->group(function () {
    Route::get('/rooms/{room}/reviews/create', [RoomReviewController::class, 'create'])
        ->name('rooms.reviews.create');
    Route::post('/rooms/{room}/reviews', [RoomReviewController::class, 'store'])
        ->name('rooms.reviews.store');
});

// Categories (категории)
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/categories/{id}', [CategoryController::class, 'show'])->name('categories.show');

// Board games (настольные игры)
Route::get('/board-games', [BoardGameController::class, 'index'])->name('board-games.index');

// Menu (меню)
Route::get('/menu', [MenuItemController::class, 'index'])->name('menu.index');

// Бронирование + оплата
Route::middleware('auth')->group(function () {

    // Форма бронирования
    Route::get('/booking/{room_id}', [OrderController::class, 'bookingForm'])
        ->name('booking.form');

    // Создание заказа
    Route::post('/booking/{room_id}', [OrderController::class, 'createBooking'])
        ->name('booking.create');

    // Успешное бронирование (оплата отключена)
    Route::get('/payment/{order_id}/success', [OrderController::class, 'success'])
        ->name('payment.success');
});

// Тайный покупатель (пользователь) — доступ только если есть назначенные задания
Route::middleware(['auth', 'mystery_shopper'])->group(function () {
    Route::get('/mystery-shopper/tasks', [MysteryShopperTaskController::class, 'index'])
        ->name('mystery-shopper.tasks.index');
    Route::get('/mystery-shopper/tasks/{task}/link', [MysteryShopperTaskController::class, 'linkForm'])
        ->name('mystery-shopper.tasks.link');
    Route::post('/mystery-shopper/tasks/{task}/link', [MysteryShopperTaskController::class, 'linkStore'])
        ->name('mystery-shopper.tasks.link.store');

    Route::get('/mystery-shopper/tasks/{task}/report', [MysteryShopperReportController::class, 'create'])
        ->name('mystery-shopper.reports.create');
    Route::post('/mystery-shopper/tasks/{task}/report', [MysteryShopperReportController::class, 'store'])
        ->name('mystery-shopper.reports.store');
});

// История заказов пользователя
Route::middleware('auth')->group(function () {
    Route::get('/orders/history', [OrderController::class, 'userOrdersHistory'])->name('orders.history');
    Route::post('/orders/{order_id}/cancel', [OrderController::class, 'cancelBooking'])->name('orders.cancel');

    Route::get('/reviews/my', [UserReviewController::class, 'index'])->name('reviews.my');
});

// Logout
Route::post('/logout', function () {
    Auth::logout();
    return redirect('/');
})->name('logout');

// Auth маршруты Breeze/Livewire
require __DIR__.'/auth.php';
