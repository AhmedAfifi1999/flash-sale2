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
    </div>

    <script>
        // تحميل المنتجات
        async function loadProducts() {
            try {
                const response = await fetch('/api/products?flash_sale=1');
                const data = await response.json();

                document.getElementById('loading').style.display = 'none';

                if (data.success && data.data.length > 0) {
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

            grid.innerHTML = products.map(product => `
                <div class="bg-gray-800 rounded-lg overflow-hidden shadow-lg hover:shadow-2xl transition-shadow">
                    <div class="p-6">
                        <!-- Flash Sale Badge -->
                        ${product.flash_sale_active ? `
                            <span class="flash-badge inline-block bg-red-600 text-white text-xs px-3 py-1 rounded-full mb-3">
                                🔥 Flash Sale
                            </span>
                        ` : ''}

                        <!-- Product Info -->
                        <h3 class="text-xl font-bold mb-2">${product.name}</h3>
                        <p class="text-gray-400 text-sm mb-4">${product.description || ''}</p>

                        <!-- Price -->
                        <div class="text-3xl font-bold text-green-400 mb-4">
                            $${product.price}
                        </div>

                        <!-- Stock Counter -->
                        <div class="mb-4 p-3 bg-gray-700 rounded-lg">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm text-gray-400">المخزون المتبقي:</span>
                                <span id="stock-${product.id}" class="text-2xl font-bold ${product.current_stock_redis > 0 ? 'text-green-400' : 'text-red-400'}">
                                    ${product.current_stock_redis}
                                </span>
                            </div>
                            <div class="w-full bg-gray-600 rounded-full h-2">
                                <div id="progress-${product.id}" class="bg-green-500 h-2 rounded-full transition-all"
                                     style="width: ${(product.current_stock_redis / product.initial_stock) * 100}%"></div>
                            </div>
                        </div>

                        <!-- Buy Button -->
                        <a href="/product/${product.id}"
                           class="block w-full text-center bg-gradient-to-r from-red-500 to-orange-500 hover:from-red-600 hover:to-orange-600 text-white font-bold py-3 px-6 rounded-lg transition-all">
                            ${product.current_stock_redis > 0 ? 'اشتري الآن' : 'نفذت الكمية'}
                        </a>
                    </div>
                </div>
            `).join('');

            // الاتصال بـSSE لكل منتج
            products.forEach(product => {
                connectSSE(product.id, product.initial_stock);
            });
        }

        // الاتصال بـSSE للتحديثات اللحظية
        function connectSSE(productId, initialStock) {
            const source = new EventSource(`/api/stock/stream/${productId}`);

            source.addEventListener('stockUpdate', (event) => {
                const data = JSON.parse(event.data);
                updateStockDisplay(productId, data.stock, initialStock);
            });

            source.onerror = (error) => {
                console.error(`SSE Error for product ${productId}:`, error);
                source.close();
            };
        }

        // تحديث عرض المخزون
        function updateStockDisplay(productId, stock, initialStock) {
            const stockEl = document.getElementById(`stock-${productId}`);
            const progressEl = document.getElementById(`progress-${productId}`);

            if (stockEl) {
                stockEl.textContent = stock;
                stockEl.className = `text-2xl font-bold ${stock > 0 ? 'text-green-400' : 'text-red-400'}`;
            }

            if (progressEl) {
                const percentage = (stock / initialStock) * 100;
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
        }

        // تحميل عند فتح الصفحة
        window.addEventListener('DOMContentLoaded', loadProducts);
    </script>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/products.blade.php ENDPATH**/ ?>