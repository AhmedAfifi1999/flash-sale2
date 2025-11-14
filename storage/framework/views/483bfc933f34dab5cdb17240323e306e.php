<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل المنتج - Flash Sale</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white">
    <div class="container mx-auto px-4 py-8 max-w-4xl">
        <!-- Back Button -->
        <a href="/products2" class="inline-block mb-6 text-gray-400 hover:text-white transition">
            ← العودة للمنتجات
        </a>

        <!-- Product Details -->
        <div id="product-container" class="bg-gray-800 rounded-lg p-8">
            <!-- Loading -->
            <div id="loading" class="text-center py-12">
                <div class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-red-500"></div>
            </div>
        </div>

        <!-- Purchase Status Modal -->
        <div id="status-modal" class="hidden fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50">
            <div class="bg-gray-800 rounded-lg p-8 max-w-md w-full mx-4">
                <div id="modal-content"></div>
                <button onclick="closeModal()" class="mt-6 w-full bg-gray-700 hover:bg-gray-600 text-white py-3 rounded-lg">
                    إغلاق
                </button>
            </div>
        </div>
    </div>

    <script>
        const productId = window.location.pathname.split('/').pop();
        let product = null;

        // تحميل تفاصيل المنتج
        async function loadProduct() {
            try {
                const response = await fetch(`/api/products/${productId}`);
                const data = await response.json();

                if (data.success) {
                    product = data.data;
                    renderProduct(product);
                }
            } catch (error) {
                console.error('Error:', error);
                document.getElementById('loading').innerHTML =
                    '<p class="text-red-500">حدث خطأ في تحميل المنتج</p>';
            }
        }

        // عرض المنتج
        function renderProduct(p) {
            document.getElementById('product-container').innerHTML = `
                <div class="grid md:grid-cols-2 gap-8">
                    <!-- Product Info -->
                    <div>
                        ${p.flash_sale_active ? `
                            <span class="inline-block bg-red-600 text-white text-xs px-3 py-1 rounded-full mb-3 animate-pulse">
                                🔥 Flash Sale
                            </span>
                        ` : ''}

                        <h1 class="text-4xl font-bold mb-4">${p.name}</h1>
                        <p class="text-gray-400 mb-6">${p.description || ''}</p>

                        <div class="text-5xl font-bold text-green-400 mb-6">
                            $${p.price}
                        </div>

                        <!-- Stock Info -->
                        <div class="bg-gray-700 rounded-lg p-6 mb-6">
                            <div class="flex justify-between items-center mb-4">
                                <span class="text-gray-400">المخزون المتبقي:</span>
                                <span id="stock-counter" class="text-3xl font-bold ${p.current_stock > 0 ? 'text-green-400' : 'text-red-400'}">
                                    ${p.current_stock}
                                </span>
                            </div>
                            <div class="w-full bg-gray-600 rounded-full h-3">
                                <div id="stock-progress" class="bg-green-500 h-3 rounded-full transition-all"
                                     style="width: ${(p.current_stock / p.initial_stock) * 100}%"></div>
                            </div>
                            <p class="text-gray-400 text-sm mt-2">
                                الكمية الأولية: ${p.initial_stock}
                            </p>
                        </div>
                    </div>

                    <!-- Purchase Form -->
                    <div class="bg-gray-700 rounded-lg p-6">
                        <h3 class="text-2xl font-bold mb-6">اطلب الآن</h3>

                        <form id="purchase-form" onsubmit="handlePurchase(event)">
                            <div class="mb-4">
                                <label class="block text-gray-400 mb-2">الكمية:</label>
                                <input type="number" id="quantity" min="1" max="10" value="1"
                                       class="w-full bg-gray-600 text-white px-4 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                            </div>

                            <div class="mb-4">
                                <label class="block text-gray-400 mb-2">معرّفك (اختياري):</label>
                                <input type="text" id="user-identifier" placeholder="أدخل اسمك أو بريدك"
                                       class="w-full bg-gray-600 text-white px-4 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                            </div>

                            <div class="mb-6 p-4 bg-gray-600 rounded-lg">
                                <div class="flex justify-between mb-2">
                                    <span>السعر:</span>
                                    <span>$${p.price}</span>
                                </div>
                                <div class="flex justify-between mb-2">
                                    <span>الكمية:</span>
                                    <span id="quantity-display">1</span>
                                </div>
                                <div class="border-t border-gray-500 pt-2 mt-2 flex justify-between font-bold text-xl">
                                    <span>المجموع:</span>
                                    <span id="total-price" class="text-green-400">$${p.price}</span>
                                </div>
                            </div>

                            <button type="submit" id="buy-button"
                                    class="w-full bg-gradient-to-r from-red-500 to-orange-500 hover:from-red-600 hover:to-orange-600 text-white font-bold py-4 rounded-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                                اشتري الآن 🛒
                            </button>
                        </form>

                        <p class="text-gray-400 text-xs mt-4 text-center">
                            سيتم معالجة طلبك فوراً
                        </p>
                    </div>
                </div>
            `;

            // تحديث السعر عند تغيير الكمية
            document.getElementById('quantity').addEventListener('input', (e) => {
                const qty = parseInt(e.target.value) || 1;
                document.getElementById('quantity-display').textContent = qty;
                document.getElementById('total-price').textContent = `$${(p.price * qty).toFixed(2)}`;
            });
        }

        // معالجة الشراء
        async function handlePurchase(event) {
            console.log("handlePurchase Started");
            event.preventDefault();

            const quantity = parseInt(document.getElementById('quantity').value);
            const userIdentifier = document.getElementById('user-identifier').value || null;
            const buyButton = document.getElementById('buy-button');

            buyButton.disabled = true;
            buyButton.textContent = 'جاري المعالجة...';

            try {
                const response = await fetch('/api/sync/purchase', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        quantity: quantity,
                        user_identifier: userIdentifier
                    })
                });

                const data = await response.json();

                if (data.success) {
                        document.getElementById('stock-counter').textContent = data.data.new_stock;
    document.getElementById('stock-progress').style.width = `${(data.data.new_stock / product.initial_stock) * 100}%`;
    if (data.data.new_stock <= 0) document.getElementById('buy-button').disabled = true;
    

                    showSuccessModal(data);
                } else {
                    showErrorModal(data.message);
                }

            } catch (error) {
                showErrorModal('حدث خطأ في الاتصال');
            } finally {
                buyButton.disabled = false;
                buyButton.textContent = 'اشتري الآن 🛒';
            }
        }

        // عرض رسالة النجاح
        function showSuccessModal(data) {
            document.getElementById('modal-content').innerHTML = `
                <div class="text-center">
                    <div class="text-6xl mb-4">✅</div>
                    <h3 class="text-2xl font-bold mb-4 text-green-400">تم استلام طلبك!</h3>
                    <p class="text-gray-400 mb-4">${data.message}</p>
                    <div class="bg-gray-700 rounded-lg p-4 text-right">
                        <p class="mb-2"><strong>رقم الطلب:</strong> #${data.data.purchase_id}</p>
                        <p class="mb-2"><strong>الكمية:</strong> ${data.data.quantity}</p>
                        <p class="mb-2"><strong>المبلغ:</strong> $${data.data.total_price}</p>
                        <p class="text-yellow-400 text-sm mt-4">⏱ جاري معالجة الدفع...</p>
                    </div>
                </div>
            `;
            document.getElementById('status-modal').classList.remove('hidden');
        }

        // عرض رسالة الخطأ
        function showErrorModal(message) {
            document.getElementById('modal-content').innerHTML = `
                <div class="text-center">
                    <div class="text-6xl mb-4">❌</div>
                    <h3 class="text-2xl font-bold mb-4 text-red-400">فشل الطلب</h3>
                    <p class="text-gray-400">${message}</p>
                </div>
            `;
            document.getElementById('status-modal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('status-modal').classList.add('hidden');
        }

        // SSE للتحديثات اللحظية
        function connectSSE(productId) {
            const source = new EventSource(`/api/stock/stream/${productId}`);

            source.addEventListener('stockUpdate', (event) => {
                const data = JSON.parse(event.data);
                updateStock(data.stock);
            });

            source.onerror = () => source.close();
        }

        // تحديث المخزون
        function updateStock(stock) {
            const stockEl = document.getElementById('stock-counter');
            const progressEl = document.getElementById('stock-progress');
            const buyButton = document.getElementById('buy-button');

            if (stockEl) {
                stockEl.textContent = stock;
                stockEl.className = `text-3xl font-bold ${stock > 0 ? 'text-green-400' : 'text-red-400'}`;
            }

            if (progressEl && product) {
                const percentage = (stock / product.initial_stock) * 100;
                progressEl.style.width = `${percentage}%`;

                if (percentage > 50) {
                    progressEl.className = 'bg-green-500 h-3 rounded-full transition-all';
                } else if (percentage > 20) {
                    progressEl.className = 'bg-yellow-500 h-3 rounded-full transition-all';
                } else {
                    progressEl.className = 'bg-red-500 h-3 rounded-full transition-all';
                }
            }

            if (buyButton) {
                if (stock <= 0) {
                    buyButton.disabled = true;
                    buyButton.textContent = 'نفذت الكمية ❌';
                } else {
                    buyButton.disabled = false;
                    buyButton.textContent = 'اشتري الآن 🛒';
                }
            }
        }

        // تحميل عند فتح الصفحة
        window.addEventListener('DOMContentLoaded', loadProduct);
    </script>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/product-detail2.blade.php ENDPATH**/ ?>