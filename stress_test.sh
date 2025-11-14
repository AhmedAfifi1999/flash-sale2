#!/bin/bash

##############################################
# Flash Sale Stress Test
# يختبر النظام تحت ضغط شديد
##############################################

# Configuration
BASE_URL="${1:-http://localhost:8080}"  # المنفذ الصحيح
PRODUCT_ID="${2:-1}"
CONCURRENT_USERS="${3:-1000}"
DURATION="${4:-60}"  # seconds

echo "🔥 Flash Sale Stress Test"
echo "================================"
echo "Target: $BASE_URL"
echo "Product ID: $PRODUCT_ID"
echo "Concurrent Users: $CONCURRENT_USERS"
echo "Duration: $DURATION seconds"
echo "================================"
echo ""

# التحقق من وجود Apache Bench
if ! command -v ab &> /dev/null; then
    echo "❌ Apache Bench (ab) is not installed"
    echo "Install: sudo apt-get install apache2-utils"
    exit 1
fi

# إنشاء ملف البيانات
cat > /tmp/purchase_data.json << EOF
{
  "product_id": $PRODUCT_ID,
  "quantity": 1,
  "user_identifier": "stress_test_user"
}
EOF

# تشغيل الاختبار
echo "🚀 Starting stress test..."
echo ""

ab -n 1000 \
   -c $CONCURRENT_USERS \
   -t $DURATION \
   -s 30 \
   -p /tmp/purchase_data.json \
   -T "application/json" \
   -H "Accept: application/json" \
   "${BASE_URL}/api/purchase"

# تنظيف
rm -f /tmp/purchase_data.json

echo ""
echo "✅ Stress test completed!"
echo ""
echo "📊 Run analysis with:"
echo "php artisan flash:monitor $PRODUCT_ID"
