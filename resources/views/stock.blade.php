<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Live Stock Updates</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; margin-top: 50px; }
        h1 { font-size: 2rem; }
        .status { margin-top: 20px; font-size: 1.2rem; color: #555; }
    </style>
</head>
<body>
    <h1>📦 Live Stock Tracker</h1>
    <div>Product ID: <strong id="product-id">{{ $productId }}</strong></div>
    <div class="status">Stock: <strong id="stock">Loading...</strong></div>
    <div id="log"></div>

    <script>
        const productId = document.getElementById('product-id').innerText;
        const stockElement = document.getElementById('stock');
        const log = document.getElementById('log');

        // إنشاء اتصال SSE (Event Loop في المتصفح)
        const eventSource = new EventSource(`/stock/stream/${productId}`);

        eventSource.addEventListener('stockUpdate', (event) => {
            const data = JSON.parse(event.data);
            stockElement.innerText = data.stock;
            log.innerHTML = `<p>Updated at: ${data.updated_at}</p>`;
        });

        eventSource.onerror = (error) => {
            stockElement.innerText = '❌ Connection lost';
            console.error('SSE Error:', error);
        };
    </script>
</body>
</html>
