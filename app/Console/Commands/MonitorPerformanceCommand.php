<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Purchase;
use App\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class MonitorPerformanceCommand extends Command
{
    protected $signature = 'flash:monitor {product_id}';
    protected $description = 'Monitor Flash Sale performance and detect overselling';

    public function handle(StockService $stockService): int
    {
        $productId = $this->argument('product_id');
        $product = Product::findOrFail($productId);

        $this->info("🔍 Monitoring Product: {$product->name}");
        $this->newLine();

        // 1. Stock Comparison
        $this->checkStockIntegrity($product, $stockService);

        // 2. Purchase Statistics
        $this->showPurchaseStats($productId);

        // 3. Overselling Detection
        $this->detectOverselling($product);

        // 4. Performance Metrics
        $this->showPerformanceMetrics($productId);

        return self::SUCCESS;
    }

    /**
     * التحقق من تطابق المخزون
     */
    private function checkStockIntegrity(Product $product, StockService $stockService): void
    {
        $dbStock = $product->current_stock;
        $redisStock = $stockService->getStock($product->id);
        $completedPurchases = Purchase::where('product_id', $product->id)
            ->where('status', 'completed')
            ->sum('quantity');

        $expectedStock = $product->initial_stock - $completedPurchases;

        $this->table(
            ['Source', 'Value'],
            [
                ['Initial Stock', $product->initial_stock],
                ['Completed Purchases', $completedPurchases],
                ['Expected Stock', $expectedStock],
                ['Database Stock', $dbStock],
                ['Redis Stock', $redisStock],
            ]
        );

        // التحقق من التطابق
        if ($redisStock !== $expectedStock) {
            $this->warn("⚠️  Redis stock mismatch! Expected: {$expectedStock}, Got: {$redisStock}");
        } else {
            $this->info("✅ Redis stock is accurate");
        }

        if ($dbStock !== $expectedStock) {
            $this->warn("⚠️  Database stock mismatch! Expected: {$expectedStock}, Got: {$dbStock}");
        } else {
            $this->info("✅ Database stock is accurate");
        }

        $this->newLine();
    }

    /**
     * إحصائيات الطلبات
     */
    private function showPurchaseStats(int $productId): void
    {
        $stats = Purchase::where('product_id', $productId)
            ->select('status', DB::raw('count(*) as count'), DB::raw('sum(quantity) as total_quantity'))
            ->groupBy('status')
            ->get();

        $this->info('📊 Purchase Statistics:');
        $this->table(
            ['Status', 'Count', 'Total Quantity'],
            $stats->map(fn($s) => [$s->status, $s->count, $s->total_quantity])
        );
        $this->newLine();
    }

    /**
     * كشف الـOverselling
     */
    private function detectOverselling(Product $product): void
    {
        $completedQty = Purchase::where('product_id', $product->id)
            ->where('status', 'completed')
            ->sum('quantity');

        if ($completedQty > $product->initial_stock) {
            $this->error("❌ OVERSELLING DETECTED!");
            $this->error("Sold: {$completedQty} | Available: {$product->initial_stock}");
            $this->error("Oversold by: " . ($completedQty - $product->initial_stock) . " units");
        } else {
            $this->info("✅ No overselling detected");
            $remaining = $product->initial_stock - $completedQty;
            $this->info("Remaining stock: {$remaining} units");
        }

        $this->newLine();
    }

    /**
     * مقاييس الأداء
     */
    private function showPerformanceMetrics(int $productId): void
    {
        $purchases = Purchase::where('product_id', $productId)
            ->whereNotNull('reserved_at')
            ->get();

        if ($purchases->isEmpty()) {
            $this->warn('No completed purchases to analyze');
            return;
        }

        // حساب زمن المعالجة
        $processingTimes = [];
        foreach ($purchases as $purchase) {
            if ($purchase->paid_at) {
                $time = $purchase->reserved_at->diffInMilliseconds($purchase->paid_at);
                $processingTimes[] = $time;
            }
        }

        if (!empty($processingTimes)) {
            sort($processingTimes);
            $count = count($processingTimes);

            $this->info('⏱️  Payment Processing Time:');
            $this->table(
                ['Metric', 'Value (ms)'],
                [
                    ['Min', min($processingTimes)],
                    ['Max', max($processingTimes)],
                    ['Avg', round(array_sum($processingTimes) / $count, 2)],
                    ['p50', $this->percentile($processingTimes, 50)],
                    ['p95', $this->percentile($processingTimes, 95)],
                    ['p99', $this->percentile($processingTimes, 99)],
                ]
            );
        }

        // معدل النجاح
        $total = $purchases->count();
        $completed = $purchases->where('status', 'completed')->count();
        $failed = $purchases->where('status', 'failed')->count();

        $successRate = $total > 0 ? round(($completed / $total) * 100, 2) : 0;

        $this->newLine();
        $this->info("Success Rate: {$successRate}% ({$completed}/{$total})");
        $this->info("Failed: {$failed}");
    }

    /**
     * حساب الـPercentile
     */
    private function percentile(array $sorted, float $percentile): float
    {
        $index = ceil((count($sorted) * $percentile) / 100) - 1;
        return $sorted[max(0, $index)] ?? 0;
    }
}
