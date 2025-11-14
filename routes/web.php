<?php

use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

// Purchase endpoints
Route::post('/purchase', [PurchaseController::class, 'store']);
Route::get('/purchase/{id}', [PurchaseController::class, 'show']);

// Stock management (سنضيفه في الخطوة القادمة)
Route::get('/products', [StockController::class, 'index']);
Route::get('/products/{id}', [StockController::class, 'show']);
Route::get('/products2', [StockController::class, 'indexProducts']);



// SSE endpoint للتحديثات اللحظية (سنضيفه قريبًا)
Route::get('/stock/stream/{productId}', [StockController::class, 'stream']);


Route::get('/', function () {
    return view('welcome');
});

// صفحة المنتجات
Route::get('/products', function () {
    return view('products');
});

Route::get('/products2', function () {
    return view('products2');
});


// صفحة تفاصيل المنتج
Route::get('/product/{id}', function ($id) {
    return view('product-detail');
});
Route::get('/product2/{id}', function ($id) {
    return view('product-detail2');
});
