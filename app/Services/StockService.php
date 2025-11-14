<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class StockService
{
    private const STOCK_PREFIX = 'product_stock:';
    private const CHANNEL_PREFIX = 'stock_update:';

    /**
     * تهيئة المخزون في Redis من الـDatabase
     */
    public function initializeStock(int $productId, int $stock): void
    {
        $key = self::STOCK_PREFIX . $productId;
        Redis::set($key, $stock);
        Log::info("Stock initialized for product {$productId}: {$stock}");
    }

    /**
     * قراءة المخزون الحالي من Redis
     */
    public function getStock(int $productId): int
    {
        $key = self::STOCK_PREFIX . $productId;
        $stock = Redis::get($key);

        return $stock !== null ? (int) $stock : 0;
    }

    /**
     * الحجز الذري (Atomic Reservation)
     * يمنع الـ race conditions تمامًا
     */
    public function reserveStock(int $productId, int $quantity): bool
    {
        $key = self::STOCK_PREFIX . $productId;

        // خصم ذري من Redis
        $newStock = Redis::decrby($key, $quantity);

        // إذا أصبح المخزون سالب = فشل الحجز
        if ($newStock < 0) {
            // Rollback فوري
            Redis::incrby($key, $quantity);

            Log::warning("Stock reservation failed for product {$productId}, quantity {$quantity}");
            return false;
        }

        Log::info("Stock reserved for product {$productId}: {$quantity} units, remaining: {$newStock}");

        // بث التحديث للمستخدمين (SSE)
        $this->broadcastStockUpdate($productId, $newStock);

        return true;
    }

    /**
     * إرجاع المخزون (Rollback عند فشل الدفع)
     */
    public function releaseStock(int $productId, int $quantity): void
    {
        $key = self::STOCK_PREFIX . $productId;
        $newStock = Redis::incrby($key, $quantity);

        Log::info("Stock released for product {$productId}: {$quantity} units, new stock: {$newStock}");

        // بث التحديث
        $this->broadcastStockUpdate($productId, $newStock);
    }

    /**
     * بث التحديثات عبر Redis Pub/Sub
     */
    private function broadcastStockUpdate(int $productId, int $stock): void
    {
        $channel = self::CHANNEL_PREFIX . $productId;

        $data = json_encode([
            'product_id' => $productId,
            'stock' => $stock,
            'timestamp' => now()->toIso8601String(),
        ]);

        Redis::publish($channel, $data);
    }

    /**
     * مسح كل بيانات المخزون (للتجربة)
     */
    public function clearAllStock(): void
    {
        $keys = Redis::keys(self::STOCK_PREFIX . '*');

        if (!empty($keys)) {
            Redis::del($keys);
        }

        Log::info("All stock data cleared from Redis");
    }
}
