<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Master Data API endpoints (Tabulator)
Route::get('/members-data', [MemberController::class, 'apiData'])->name('members.api');
Route::get('/categories-data', [CategoryController::class, 'apiData'])->name('categories.api');
Route::get('/products-data', [ProductController::class, 'apiData'])->name('products.api');
Route::get('/users-data', [UserController::class, 'apiData'])->name('users.api');
Route::get('/transactions-data', [TransactionController::class, 'apiData'])->name('transactions.api');

// Master Data CRUD Resources
Route::resource('members', MemberController::class)->except(['show']);
Route::resource('categories', CategoryController::class)->except(['show']);
Route::resource('products', ProductController::class)->except(['show']);
Route::resource('users', UserController::class)->except(['show']);

// Transactions (Order & History)
Route::resource('transactions', TransactionController::class)->only(['index', 'create', 'store', 'show', 'update', 'destroy']);

// Reports
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/transactions', [ReportController::class, 'transactions'])->name('transactions');
    Route::get('/products', [ReportController::class, 'products'])->name('products');
    Route::get('/members', [ReportController::class, 'members'])->name('members');
});
