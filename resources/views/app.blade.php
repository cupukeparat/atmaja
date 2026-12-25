<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title inertia>{{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.ico">
    <script>
        // Terapkan tema sebelum halaman digambar (hindari kedip).
        (function () { try { var t = localStorage.getItem('atmaja.theme'); if (['sage', 'navy', 'dark'].indexOf(t) < 0) t = 'sage'; document.documentElement.dataset.theme = t; } catch (e) { document.documentElement.dataset.theme = 'sage'; } })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
