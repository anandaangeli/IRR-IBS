<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - IRR</title>
    <link rel="icon" href="/ibs-logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; background: #F3F4F6; color: #1D2229; font-family: "Public Sans", "Segoe UI", Arial, sans-serif; }
        .card { width: 100%; max-width: 460px; padding: 40px 32px; text-align: center; background: #fff; border: 1px solid #DCDFE4; border-radius: 20px; box-shadow: 0 12px 32px -8px rgba(29, 34, 41, .08); }
        img { width: 56px; height: 56px; }
        .code { margin: 20px 0 4px; color: #D9232D; font-size: 56px; font-weight: 700; line-height: 1; }
        h1 { margin: 0 0 8px; font-size: 22px; }
        p { margin: 0; color: #5F6875; font-size: 15px; line-height: 1.5; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 28px; }
        a, button { display: inline-flex; align-items: center; padding: 11px 20px; border-radius: 10px; font: 600 15px "Public Sans", Arial, sans-serif; text-decoration: none; cursor: pointer; }
        .primary { border: 0; background: #D9232D; color: #fff; }
        .ghost { border: 1px solid #DCDFE4; background: #fff; color: #1D2229; }
        .foot { margin-top: 24px; font-size: 12px; }
    </style>
</head>
<body>
<div class="card">
    <img src="/ibs-logo.png" alt="IBS">
    <div class="code">@yield('code')</div>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <div class="actions">
        @hasSection('actions')
            @yield('actions')
        @else
            <button type="button" class="ghost" onclick="history.length > 1 ? history.back() : location.assign('/dashboard')">Kembali</button>
            <a class="primary" href="/dashboard">Ke Dashboard</a>
        @endif
    </div>
    <p class="foot">PT Infrastruktur Bisnis Sejahtera</p>
</div>
</body>
</html>
