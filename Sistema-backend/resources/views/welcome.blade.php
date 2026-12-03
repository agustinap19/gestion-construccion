<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} — API</title>
    <style>
        body { font-family: system-ui, sans-serif; display: grid; place-items: center; min-height: 100vh; margin: 0; background: #f3f4f6; color: #1f2937; }
        main { text-align: center; padding: 2rem; }
        a { color: #2563eb; }
    </style>
</head>
<body>
    <main>
        <h1>{{ config('app.name') }}</h1>
        <p>Este es el servidor de la API. La aplicación web está en
            <a href="{{ config('app.frontend_url') }}">{{ config('app.frontend_url') }}</a>.</p>
    </main>
</body>
</html>
