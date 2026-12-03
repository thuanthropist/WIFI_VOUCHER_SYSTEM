<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Matengenezo / Maintenance</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: system-ui, sans-serif; background: #f8fafc; color: #0f172a; padding: 24px; box-sizing: border-box; }
        .card { max-width: 420px; text-align: center; background: #fff; border-radius: 16px; padding: 32px; box-shadow: 0 10px 30px rgba(15, 23, 42, .08); }
        h1 { font-size: 20px; margin: 0 0 8px; }
        p { color: #475569; line-height: 1.5; margin: 8px 0 0; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Tunafanya matengenezo</h1>
        <p>{{ $message ?: 'Huduma itarudi hivi punde. Asante kwa uvumilivu.' }}</p>
        <p style="font-size: 13px">We are doing maintenance and will be back shortly.</p>
    </div>
</body>
</html>
