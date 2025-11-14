<?php

use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Http\Request;
use React\EventLoop\Factory as Loop;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StockController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ProductController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');






// تعطيل الـPrefix للـAPI routes (اختياري)
// أو استخدم: Route::prefix('api')->group(function() { ... });

// Purchase endpoints

Route::prefix('products')->group(function () {
    Route::get('/', [ProductController::class, 'index']); // جميع المنتجات
    Route::get('/flash-sale', [ProductController::class, 'flashSaleProducts']); // منتجات Flash Sale فقط
    Route::get('/stock', [ProductController::class, 'getStock']); // المخزون فقط
    Route::post('/{id}/buy', [ProductController::class, 'buyProduct']); // شراء منتج
    Route::get('/{id}', [ProductController::class, 'show']); // منتج محدد
});

Route::post('/purchase', [PurchaseController::class, 'store'])->name('purchase.store');
Route::get('/purchase/{id}', [PurchaseController::class, 'show'])->name('purchase.show');

Route::post('/test', [PurchaseController::class, 'test'])->name('purchase.test');


Route::post('/sync/purchase', [PurchaseController::class, 'buyProduct'])->name('purchase.syncStore');


// Route::get('/products', [StockController::class, 'index'])->name('products.index');
// Route::get('/products/{id}', [StockController::class, 'show'])->name('products.show');

// SSE endpoint للتحديثات اللحظية
Route::get('/stock/stream/{productId}', [StockController::class, 'stream'])->name('stock.stream');
