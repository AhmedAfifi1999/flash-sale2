<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class StockController extends Controller
{
    public function __construct(
        private StockService $stockService
    ) {}

    /**
     * عرض كل المنتجات مع المخزون الحالي
     */
    public function index(Request $request)
    {
        $query = Product::query();

        // فلترة Flash Sale فقط
        if ($request->has('flash_sale')) {
            $query->flashSale();
        }

        $products = $query->get()->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'initial_stock' => $product->initial_stock,
                'current_stock_db' => $product->current_stock,
                'current_stock_redis' => $this->stockService->getStock($product->id),
                'is_flash_sale' => $product->is_flash_sale,
                'flash_sale_active' => $product->isFlashSaleActive(),
                'flash_sale_starts_at' => $product->flash_sale_starts_at,
                'flash_sale_ends_at' => $product->flash_sale_ends_at,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    public function indexProducts()
{

    $q = Product::query();

    $items = $q->orderBy('id')->get()->map(function ($p) {
        return [
            'id'                => $p->id,
            'name'              => $p->name,
            'description'       => $p->description,
            'price'             => $p->price,                 // أو price_cents/100
            'stock'             => (int) $p->stock,           // من DB
            'initial_stock'     => (int) ($p->initial_stock ?? $p->stock),
            'flash_sale_active' => $p->is_flash_sale && $p->isFlashSaleActive(),
        ];
    });

    return response()->json(['success' => true, 'data' => $items]);
}

    /**
     * عرض منتج واحد
     */
    public function show($id)
    {
        $product = Product::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'initial_stock' => $product->initial_stock,
                'current_stock_db' => $product->current_stock,
                'current_stock_redis' => $this->stockService->getStock($product->id),
                'is_flash_sale' => $product->is_flash_sale,
                'flash_sale_active' => $product->isFlashSaleActive(),
                'flash_sale_starts_at' => $product->flash_sale_starts_at,
                'flash_sale_ends_at' => $product->flash_sale_ends_at,
            ],
        ]);
    }

    /**
     * SSE Stream - بث التحديثات اللحظية للمخزون
     * هذا الـendpoint يبقى مفتوح ويرسل تحديثات فورية
     */
    public function stream($productId)
    {


        // التحقق من وجود المنتج
        $product = Product::findOrFail($productId);

        // إعداد الـHeaders للـSSE
        return response()->stream(function () use ($productId) {
            // إرسال المخزون الحالي فورًا
            $currentStock = $this->stockService->getStock($productId);
            echo "event: stockUpdate\n";
            echo "data: " . json_encode([
                'product_id' => $productId,
                'stock' => $currentStock,
                'timestamp' => now()->toIso8601String(),
            ]) . "\n\n";

            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();

            // الاشتراك في قناة Redis Pub/Sub
            $channel = "stock_update:{$productId}";

            Redis::subscribe([$channel], function ($message) {
                echo "event: stockUpdate\n";
                echo "data: {$message}\n\n";

                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            });

        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no', // لـNginx
            'Connection' => 'keep-alive',
        ]);
    }
}
