<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();

            // علاقة مع المنتج
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->onDelete('cascade');

            // معلومات المستخدم (يمكن IP أو User ID أو Session)
            $table->string('user_identifier', 100);

            // تفاصيل الطلب
            $table->integer('quantity')->unsigned();
            $table->decimal('total_price', 10, 2);

            // حالة الطلب
            $table->enum('status', [
                'pending',      // تم إنشاء الطلب وحجز المخزون
                'processing',   // جاري معالجة الدفع
                'completed',    // تم الدفع بنجاح
                'failed',       // فشل الدفع
                'refunded'      // تم الإرجاع
            ])->default('pending');

            // معلومات الدفع
            $table->string('payment_method', 50)->nullable();
            $table->text('failure_reason')->nullable();

            // التواريخ المهمة
            $table->timestamp('reserved_at')->nullable();  // وقت حجز المخزون
            $table->timestamp('paid_at')->nullable();       // وقت إتمام الدفع

            $table->timestamps();

            // Indexes للأداء
            $table->index(['product_id', 'status']);
            $table->index('user_identifier');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
