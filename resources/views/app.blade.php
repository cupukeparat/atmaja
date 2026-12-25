<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title inertia>{{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.ico">
    <script>
        // Terapkan tema sebelum halaman digambar (hindari kedip).
        (function () {
            var d = document.documentElement, t = 'sage', m = 'light';
            try {
                t = localStorage.getItem('atmaja.theme') || 'sage';
                if (t === 'dark') { t = 'sage'; localStorage.setItem('atmaja.mode', 'dark'); } // versi lama
                if (t !== 'sage' && t !== 'navy') t = 'sage';
                m = localStorage.getItem('atmaja.mode') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            } catch (e) {}
            d.dataset.theme = t; d.dataset.mode = m === 'dark' ? 'dark' : 'light';
        })();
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
