<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>معالجة الدفع...</title>
    <style>
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: #f8fafc; color: #1e293b; text-align: center; }
        .card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .loader { border: 4px solid #f3f3f3; border-top: 4px solid #4f46e5; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 20px auto; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="card">
        <div class="loader"></div>
        <h2>يتم معالجة عملية الدفع...</h2>
        <p>يرجى الانتظار، سيتم توجيهك إلى التطبيق تلقائياً.</p>
        <p style="font-size: 0.8rem; color: #64748b;">ID: {{ $paymentId }}</p>
    </div>
    <script>
        setTimeout(function() {
            const payload = @json($callbackPayload);
            if (window.FlutterBridge) {
                window.FlutterBridge.postMessage(JSON.stringify(payload));
            } else {
                console.log('Payment completed. FlutterBridge not found.');
            }
        }, 1500);
    </script>
</body>
</html>
