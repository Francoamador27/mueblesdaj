<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirigiendo a MercadoPago...</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .container {
            text-align: center;
            background: #fff;
            border-radius: 12px;
            padding: 48px 40px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
            max-width: 380px;
            width: 90%;
        }
        .logo {
            width: 160px;
            margin-bottom: 28px;
        }
        .spinner {
            width: 44px;
            height: 44px;
            border: 4px solid #e8e8e8;
            border-top-color: #009ee3;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 24px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        h1 {
            font-size: 18px;
            color: #333;
            margin-bottom: 8px;
            font-weight: 600;
        }
        p {
            font-size: 14px;
            color: #777;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <img
            class="logo"
            src="{{ asset('vendor/mercadopago/images/mercadopago-logo.png') }}"
            alt="MercadoPago"
        >
        <div class="spinner"></div>
        <h1>Redirigiendo al pago</h1>
        <p>Estás siendo redirigido al sitio seguro de MercadoPago.</p>
    </div>
</body>
</html>
