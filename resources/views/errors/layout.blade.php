@php
    $homeUrl = match (true) {
        request()->is('student', 'student/*') => url('/student'),
        request()->is('instructor', 'instructor/*') => url('/instructor'),
        request()->is('advisor', 'advisor/*') => url('/advisor'),
        default => url('/'),
    };
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') — معاهد أبوقير العليا</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=El+Messiri:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem;
            font-family: "El Messiri", system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif; color: #1f2a24;
            background: radial-gradient(120% 120% at 100% 0%, #1d6a4d 0%, #144935 45%, #0e3426 100%); }
        .card { background: #fff; border-radius: 1.5rem; padding: 2.5rem 2rem; max-width: 30rem; width: 100%; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,.3); }
        .logo { height: 4.5rem; margin-bottom: 1rem; }
        .code { font-size: 3.5rem; font-weight: 700; line-height: 1; background: linear-gradient(135deg, #ffd700, #daa520); -webkit-background-clip: text; background-clip: text; color: transparent; margin: 0 0 .5rem; }
        h1 { font-size: 1.4rem; margin: 0 0 .6rem; }
        p { color: #6b7570; margin: 0 0 1.75rem; line-height: 1.8; }
        .actions { display: flex; gap: .75rem; justify-content: center; flex-wrap: wrap; }
        a, button { font-family: inherit; font-weight: 700; font-size: 1rem; padding: .75rem 1.5rem; border-radius: .8rem; text-decoration: none; border: 0; cursor: pointer; }
        .primary { background: #144935; color: #fff; }
        .secondary { background: #f0f1ee; color: #1f2a24; }
    </style>
</head>
<body>
    <main class="card">
        <img src="{{ asset('images/logo-icon.png') }}" alt="معاهد أبوقير العليا" class="logo">
        <p class="code">@yield('code')</p>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a href="{{ $homeUrl }}" class="primary">الصفحة الرئيسية</a>
            <button type="button" class="secondary" onclick="history.length > 1 ? history.back() : location.reload()">رجوع</button>
        </div>
    </main>
</body>
</html>
