<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flash Sale - المنتجات</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes pulse-red {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .flash-badge {
            animation: pulse-red 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
    </style>
</head>
<body class="bg-gray-900 text-white">
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="text-center mb-12">
            <h1 class="text-5xl font-bold mb-4 bg-gradient-to-r from-red-500 to-orange-500 bg-clip-text text-transparent">
                🔥 Flash Sale
            </h1>
            <p class="text-gray-400 text-lg">عروض محدودة - اشتري الآن قبل نفاذ الكمية!</p>
        </div>

        <!-- Products Grid -->
        <div id="products-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- سيتم تحميل المنتجات هنا -->
        </div>

        <!-- Loading State -->
        <div id="loading" class="text-center py-12">
            <div class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-red-500"></div>
            <p class="mt-4 text-gray-400">جاري تحميل المنتجات...</p>
        </div>

        <!-- Refresh Button -->
        <div class="text-center mt-8">
            <button id="refresh-btn" class="bg-gray-700 hover:bg-gray-600 text-white font-bold py-2 px-6 rounded-lg transition-all">
                تحديث المخزون
            </button>
        </div>
    </div>

    <script>
        // دالة مساعدة للحصول على المخزون
        function getProductStock(product) {
            // تحقق من current_stock مباشرة
            const stock = product.current_stock;
            
            console.log('Raw stock value:', stock, 'Type:', typeof stock);
            
            if (stock === null || stock === undefined || stock === 'null' || stock === 'undefined') {
                return 0;
            }
            
            const numericStock = parseInt(stock);
            return isNaN(numericStock) ? 0 : Math.max(0, numericStock);
        }

        // دالة مساعدة للحصول على المخزون الأولي
        function getInitialStock(product) {
            const initialStock = product.initial_stock;
            
            if (initialStock === null || initialStock === undefined) {
                return 100;
            }
            
            const numericInitialStock = parseInt(initialStock);
            return isNaN(numericInitialStock) ? 100 : Math.max(1, numericInitialStock);
        }

        // تحميل المنتجات
        async function loadProducts() {
            try {
                const response = await fetch('/api/products/flash-sale');
                const data = await response.json();

                console.log('API Response:', data);

                document.getElementById('loading').style.display = 'none';

                if (data.success && data.data && data.data.length > 0) {
                    renderProducts(data.data);
                } else {
                    document.getElementById('products-grid').innerHTML =
                        '<p class="col-span-full text-center text-gray-400 py-12">لا توجد منتجات متاحة حالياً</p>';
                }
            } catch (error) {
                console.error('Error loading products:', error);
                document.getElementById('loading').innerHTML =
                    '<p class="text-red-500">حدث خطأ في تحميل المنتجات</p>';
            }
        }

        // عرض المنتجات
        function renderProducts(products) {
            const grid = document.getElementById('products-grid');

            grid.innerHTML = products.map(product => {
                // استخدام الدوال المساعدة للحصول على القيم
                const currentStock = getProductStock(product);
                const initialStock = getInitialStock(product);
                const productId = product.id || 0;
                const productName = product.name || 'منتج بدون اسم';
                const productDescription = product.description || '';
                const productPrice = product.price || 0;
                const flashSaleActive = product.is_flash_sale || false;

                // تحقق إضافي
                console.log(`Product ${productId}:`, { 
                    currentStock, 
                    initialStock,
                    rawCurrentStock: product.current_stock,
                    rawInitialStock: product.initial_stock,
                    flashSaleActive: product.is_flash_sale
                });

                return `
                <div class="bg-gray-800 rounded-lg overflow-hidden shadow-lg hover:shadow-2xl transition-shadow">
                    <div class="p-6">
                        <!-- Flash Sale Badge -->
                        ${flashSaleActive ? `
                            <span class="flash-badge inline-block bg-red-600 text-white text-xs px-3 py-1 rounded-full mb-3">
                                🔥 Flash Sale
                            </span>
                        ` : ''}

                        <!-- Product Info -->
                        <h3 class="text-xl font-bold mb-2">${productName}</h3>
                        <p class="text-gray-400 text-sm mb-4">${productDescription || 'لا يوجد وصف متاح'}</p>

                        <!-- Price -->
                        <div class="text-3xl font-bold text-green-400 mb-4">
                            $${productPrice}
                        </div>

                        <!-- Stock Counter -->
                        <div class="mb-4 p-3 bg-gray-700 rounded-lg">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm text-gray-400">المخزون المتبقي:</span>
                                <span id="stock-${productId}" class="text-2xl font-bold ${currentStock > 0 ? 'text-green-400' : 'text-red-400'}">
                                    ${currentStock}
                                </span>
                            </div>
                            <div class="w-full bg-gray-600 rounded-full h-2">
                                <div id="progress-${productId}" class="bg-green-500 h-2 rounded-full transition-all"
                                     style="width: ${Math.max(0, (currentStock / initialStock) * 100)}%"></div>
                            </div>
                            <!-- رسالة نفاذ الكمية -->
                            ${currentStock <= 0 ? `
                                <p class="text-red-400 text-sm mt-2 text-center">⏰ نفذت الكمية</p>
                            ` : ''}
                        </div>

                        <!-- Buttons Container -->
                        <div class="space-y-3">
                            <!-- Buy Button -->
                            <button onclick="buyProduct(${productId})"
                               class="w-full text-center bg-gradient-to-r from-red-500 to-orange-500 hover:from-red-600 hover:to-orange-600 text-white font-bold py-3 px-6 rounded-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                               ${currentStock <= 0 ? 'disabled' : ''}>
                               🛒 اشتري الآن
                            </button>

                            <!-- Details Button -->
                            <button onclick="viewProductDetails(${productId})"
                               class="w-full text-center bg-gray-700 hover:bg-gray-600 border border-gray-600 text-white font-bold py-3 px-6 rounded-lg transition-all flex items-center justify-center gap-2">
                               <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                   <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                                   <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd" />
                               </svg>
                               عرض التفاصيل
                            </button>
                        </div>
                    </div>
                </div>
            `}).join('');
        }

        // عرض تفاصيل المنتج
        function viewProductDetails(productId) {
            // افتح صفحة تفاصيل المنتج في نافذة جديدة
            window.open(`/product/${productId}`, '_blank');
        }

        // شراء المنتج
        async function buyProduct(productId) {
            try {
                const response = await fetch(`/api/products/${productId}/buy`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    }
                });

                const data = await response.json();

                if (data.success) {
                    // تحديث المخزون المحلي
                    const newStock = data.newStock || data.stock || data.current_stock || 0;
                    updateStockDisplay(productId, newStock);
                    
                    // عرض رسالة النجاح
                    showMessage('تم الشراء بنجاح!', 'success');
                } else {
                    showMessage('حدث خطأ أثناء الشراء: ' + (data.message || 'غير معروف'), 'error');
                }
            } catch (error) {
                console.error('Error buying product:', error);
                showMessage('حدث خطأ أثناء الشراء', 'error');
            }
        }

        // عرض الرسائل
        function showMessage(message, type) {
            const messageEl = document.createElement('div');
            messageEl.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg transition-all ${
                type === 'success' ? 'bg-green-600' : 'bg-red-600'
            }`;
            messageEl.textContent = message;
            
            document.body.appendChild(messageEl);
            
            setTimeout(() => {
                messageEl.remove();
            }, 3000);
        }

        // تحديث عرض المخزون
        function updateStockDisplay(productId, stock) {
            const stockEl = document.getElementById(`stock-${productId}`);
            const progressEl = document.getElementById(`progress-${productId}`);
            const buyButton = document.querySelector(`button[onclick="buyProduct(${productId})"]`);
            
            if (!stockEl || !buyButton) {
                console.warn(`Element not found for product ${productId}`);
                return;
            }

            const productCard = buyButton.closest('.bg-gray-800');
            const currentStock = parseInt(stock) || 0;
            
            // تحديث عرض المخزون
            stockEl.textContent = currentStock;
            stockEl.className = `text-2xl font-bold ${currentStock > 0 ? 'text-green-400' : 'text-red-400'}`;

            // تحديث شريط التقدم
            if (progressEl) {
                const initialStock = 100;
                const percentage = Math.max(0, (currentStock / initialStock) * 100);
                progressEl.style.width = `${percentage}%`;

                // تغيير اللون حسب النسبة
                if (percentage > 50) {
                    progressEl.className = 'bg-green-500 h-2 rounded-full transition-all';
                } else if (percentage > 20) {
                    progressEl.className = 'bg-yellow-500 h-2 rounded-full transition-all';
                } else {
                    progressEl.className = 'bg-red-500 h-2 rounded-full transition-all';
                }
            }

            // تحديث حالة الزر
            if (currentStock <= 0) {
                buyButton.disabled = true;
                // إضافة رسالة نفاذ الكمية إذا لم تكن موجودة
                if (!productCard.querySelector('.out-of-stock-message')) {
                    const outOfStockMsg = document.createElement('p');
                    outOfStockMsg.className = 'text-red-400 text-sm mt-2 text-center out-of-stock-message';
                    outOfStockMsg.textContent = '⏰ نفذت الكمية';
                    buyButton.parentNode.insertBefore(outOfStockMsg, buyButton.nextSibling);
                }
            } else {
                buyButton.disabled = false;
                // إزالة رسالة نفاذ الكمية إذا كانت موجودة
                const existingMsg = productCard.querySelector('.out-of-stock-message');
                if (existingMsg) {
                    existingMsg.remove();
                }
            }
        }

        // تحديث المخزون لجميع المنتجات
        async function refreshStock() {
            try {
                const response = await fetch('/api/products/stock');
                const data = await response.json();

                if (data.success && data.stock) {
                    data.stock.forEach(item => {
                        const productId = item.productId || item.id;
                        const stock = item.stock || item.current_stock;
                        if (productId && stock !== undefined) {
                            updateStockDisplay(productId, stock);
                        }
                    });
                    showMessage('تم تحديث المخزون', 'success');
                }
            } catch (error) {
                console.error('Error refreshing stock:', error);
                showMessage('حدث خطأ في تحديث المخزون', 'error');
            }
        }

        // تحميل عند فتح الصفحة
        window.addEventListener('DOMContentLoaded', () => {
            loadProducts();
            
            // إضافة مستمع لزر التحديث
            document.getElementById('refresh-btn').addEventListener('click', refreshStock);
            
            // تحديث تلقائي كل 10 ثواني (اختياري)
            setInterval(refreshStock, 10000);
        });
    </script>
</body>
</html><?php /**PATH /var/www/html/resources/views/products2.blade.php ENDPATH**/ ?>