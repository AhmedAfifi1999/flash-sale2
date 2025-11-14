<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    // شراء منتج - النسخة النهائية
    public function buyProduct($id)
    {
        DB::beginTransaction();

        try {
            // قفل Pessimistic Lock لمنع التعديل المتزامن
            $product = Product::where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            // التحقق من المخزون بعد القفل
            if ($product->current_stock <= 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'نفذ المخزون',
                ], 400);
            }

            // خصم من المخزون
            $product->decrement('current_stock');

            // إنشاء معرف فريد للمستخدم
            $userIdentifier = $this->generateUserIdentifier();

            // تسجيل عملية الشراء
            $purchase = Purchase::create([
                'product_id' => $product->id,
                'quantity' => 1,
                'total_price' => $product->price,
                'status' => 'completed',
                'paid_at' => now(),
                'user_identifier' => $userIdentifier,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم الشراء بنجاح!',
                'newStock' => $product->current_stock,
                'purchase_id' => $purchase->id,
                'user_identifier' => $userIdentifier,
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

    // دالة مساعدة لإنشاء معرف فريد للمستخدم
    private function generateUserIdentifier()
    {
        // استخدام IP + User Agent + Timestamp لإنشاء معرف فريد
        return md5(request()->ip() . request()->userAgent() . now()->timestamp);
    }

    // الحصول على منتجات Flash Sale
    public function flashSaleProducts()
    {
        try {
            $products = Product::where('is_flash_sale', true)->get();

            return response()->json([
                'success' => true,
                'data' => $products->map(function ($product) {
                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'description' => $product->description,
                        'price' => (float) $product->price,
                        'initial_stock' => (int) $product->initial_stock,
                        'current_stock' => (int) $product->current_stock,
                        'is_flash_sale' => (bool) $product->is_flash_sale,
                        'flash_sale_starts_at' => $product->flash_sale_starts_at,
                        'flash_sale_ends_at' => $product->flash_sale_ends_at,
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Flash Sale Products Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'فشل في تحميل المنتجات'
            ], 500);
        }
    }

    // الحصول على المخزون فقط
    public function getStock()
    {
        try {
            $products = Product::where('is_flash_sale', true)->get();

            return response()->json([
                'success' => true,
                'stock' => $products->map(function ($product) {
                    return [
                        'productId' => $product->id,
                        'stock' => (int) $product->current_stock
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Get Stock Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'فشل في تحميل المخزون'
            ], 500);
        }
    }

    // عرض منتج محدد
    public function show($id)
    {
        try {
            $product = Product::findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'price' => (float) $product->price,
                    'initial_stock' => (int) $product->initial_stock,
                    'current_stock' => (int) $product->current_stock,
                    'is_flash_sale' => (bool) $product->is_flash_sale,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'المنتج غير موجود'
            ], 404);
        }
    }

    // جميع المنتجات
    public function index()
    {
        $products = Product::all();
        
        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }
}