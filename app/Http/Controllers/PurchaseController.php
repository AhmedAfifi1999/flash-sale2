<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessPaymentJob;
use App\Models\Product;
use App\Models\Purchase;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PurchaseController extends Controller
{
    public function __construct(
        private StockService $stockService
    ) {}

    /**
     * معالجة طلب الشراء
     */
        public function getStock()
    {
        $products = Product::flashSale()->get();

        return response()->json([
            'success' => true,
            'stock' => $products->map(function ($product) {
                return [
                    'productId' => $product->id,
                    'stock' => $product->current_stock
                ];
            })
        ]);
    }

    public function store(Request $request)
    {
        $startTime = microtime(true);

        // 1️⃣ التحقق من البيانات
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:10',
            'user_identifier' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid input',
                'errors' => $validator->errors(),
            ], 422);
        }

        $productId = $request->product_id;
        $quantity = $request->quantity;
        $userIdentifier = $request->user_identifier ?? $request->ip();

        // جلب المنتج
        $product = Product::findOrFail($productId);

        // التحقق من Flash Sale
        if ($product->is_flash_sale && ! $product->isFlashSaleActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Flash sale is not active',
            ], 400);
        }

        // 2️⃣ التحقق من المخزون في Redis (Pre-Check)
        $currentStock = $this->stockService->getStock($productId);

        if ($currentStock < $quantity) {
            return response()->json([
                'success' => false,
                'message' => 'Sold out! Not enough stock available',
                'available_stock' => max(0, $currentStock),
            ], 409);
        }

        // 3️⃣ الحجز الذري
        $reserved = $this->stockService->reserveStock($productId, $quantity);

        if (! $reserved) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reserve stock. Product might be sold out.',
                'available_stock' => $this->stockService->getStock($productId),
            ], 409);
        }

        // 4️⃣ إنشاء سجل الشراء
        $purchase = Purchase::create([
            'product_id' => $productId,
            'user_identifier' => $userIdentifier,
            'quantity' => $quantity,
            'total_price' => $product->price * $quantity,
            'status' => 'pending',
            'reserved_at' => now(),
        ]);

        // 5️⃣ إرسال الدفع للـQueue
        ProcessPaymentJob::dispatch($purchase->id)->onQueue('payments');

        $latency = round((microtime(true) - $startTime) * 1000, 2);

        Log::info('Purchase request completed', [
            'purchase_id' => $purchase->id,
            'latency_ms' => $latency,
        ]);

        // 6️⃣ رد فوري للمستخدم
        return response()->json([
            'success' => true,
            'message' => 'Purchase request received! Payment is being processed.',
            'data' => [
                'purchase_id' => $purchase->id,
                'product' => $product->name,
                'quantity' => $quantity,
                'total_price' => $purchase->total_price,
                'status' => 'pending',
            ],
            'latency_ms' => $latency,
        ], 201);
    }
public function test()
{
    $products = Product::all();
    $updatedCount = 0;
    
    foreach ($products as $product) {
        $product->update([
            'initial_stock' => 200,
            'current_stock' => 0
        ]);
        $updatedCount++;
    }
    
    return $updatedCount;
}

public function buyProduct(Request $request)
{
    // التحقق من البيانات المدخلة
    $validator = Validator::make($request->all(), [
        'product_id' => 'required|exists:products,id',
        'quantity' => 'required|integer|min:1|max:10',
        'user_identifier' => 'nullable|string|max:255',
    ]);

    // إذا فشل التحقق
    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'بيانات غير صالحة',
            'errors' => $validator->errors()
        ], 422);
    }

    DB::beginTransaction();

    try {
        // الحصول على البيانات المطلوبة
        $productId = $request->input('product_id');
        $quantity = $request->input('quantity');
        $userIdentifier = $request->input('user_identifier');

        // قفل Pessimistic Lock لمنع التعديل المتزامن
        $product = Product::where('id', $productId)
            ->lockForUpdate()
            ->firstOrFail();

        // التحقق من المخزون بعد القفل
        if ($product->current_stock < $quantity) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'لا يوجد مخزون كافي. المخزون المتاح: ' . $product->current_stock,
            ], 400);
        }

        // خصم من المخزون حسب الكمية المطلوبة
        $product->decrement('current_stock', $quantity);

        // استخدام user_identifier المقدم أو إنشاء واحد تلقائي
        $finalUserIdentifier = $userIdentifier ?? null;

        // تسجيل عملية الشراء
        $purchase = Purchase::create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'total_price' => $product->price * $quantity, // السعر الإجمالي
            'status' => 'completed',
            'paid_at' => now(),
            'user_identifier' => $finalUserIdentifier,
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'تم الشراء بنجاح!',
            'data' => [
                'purchase_id' => $purchase->id,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => $product->price,
                'total_price' => $purchase->total_price,
                'new_stock' => $product->current_stock,
                'user_identifier' => $finalUserIdentifier,
                'purchase_date' => $purchase->created_at->toDateTimeString(),
            ]
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        
        Log::error('Purchase Error: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ أثناء الشراء',
        ], 500);
    }
}



    /**
     * التحقق من حالة الطلب
     */
    public function show($id)
    {
        $purchase = Purchase::with('product')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $purchase->id,
                'product' => $purchase->product->name,
                'quantity' => $purchase->quantity,
                'total_price' => $purchase->total_price,
                'status' => $purchase->status,
                'created_at' => $purchase->created_at,
                'paid_at' => $purchase->paid_at,
            ],
        ]);
    }
}
