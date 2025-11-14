<?php

namespace App\Jobs;

use App\Models\Purchase;
use App\Services\StockService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPaymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 30;
    public $tries = 3;

    public function __construct(
        public int $purchaseId
    ) {}

    public function handle(StockService $stockService): void
    {
        $purchase = Purchase::findOrFail($this->purchaseId);

        Log::info("Processing payment for purchase #{$purchase->id}");

        // تحديث الحالة إلى processing
        $purchase->update(['status' => 'processing']);

        try {
            // محاكاة معالجة الدفع
            $paymentSuccess = $this->simulatePayment();

            if ($paymentSuccess) {
                // نجح الدفع
                $purchase->update([
                    'status' => 'completed',
                    'paid_at' => now(),
                    'payment_method' => 'credit_card',
                ]);

                // تحديث المخزون في الـDatabase
                $purchase->product->decrement('current_stock', $purchase->quantity);

                Log::info("Payment completed for purchase #{$purchase->id}");
            } else {
                // فشل الدفع - Rollback
                $this->handlePaymentFailure($purchase, $stockService, 'Payment gateway rejected');
            }

        } catch (\Exception $e) {
            // خطأ في المعالجة
            $this->handlePaymentFailure($purchase, $stockService, $e->getMessage());
        }
    }

    /**
     * محاكاة معالجة الدفع
     * 95% نجاح، 5% فشل (واقعي)
     */
    private function simulatePayment(): bool
    {
        // تأخير واقعي (100-500ms)
        usleep(rand(100000, 500000));

        // 95% نسبة نجاح
        return rand(1, 100) <= 95;
    }

    /**
     * معالجة فشل الدفع
     */
    private function handlePaymentFailure(
        Purchase $purchase,
        StockService $stockService,
        string $reason
    ): void {
        // تحديث الحالة
        $purchase->update([
            'status' => 'failed',
            'failure_reason' => $reason,
        ]);

        // إرجاع المخزون للـRedis
        $stockService->releaseStock($purchase->product_id, $purchase->quantity);

        Log::warning("Payment failed for purchase #{$purchase->id}: {$reason}");
    }

    /**
     * عند فشل الـJob بعد كل المحاولات
     */
    public function failed(\Throwable $exception): void
    {
        $purchase = Purchase::find($this->purchaseId);

        if ($purchase) {
            $stockService = app(StockService::class);
            $this->handlePaymentFailure($purchase, $stockService, 'Job failed: ' . $exception->getMessage());
        }

        Log::error("Job failed permanently for purchase #{$this->purchaseId}: " . $exception->getMessage());
    }
}
