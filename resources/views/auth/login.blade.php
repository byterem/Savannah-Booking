<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff login | Savannah Grill</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #faf6f0; color: #1f2a24; }
        .wrap { max-width: 400px; margin: 0 auto; padding: 40px 20px; }
        .brand { font-family: Georgia, "Times New Roman", serif; font-size: 26px; font-weight: 700; color: #1e4a3a; margin-bottom: 28px; }
        h1 { font-family: Georgia, "Times New Roman", serif; font-size: 34px; margin: 0 0 18px; }
        .card { background: #fff; border: 1px solid #e6ddcd; border-radius: 16px; padding: 20px; }
        label { display: block; margin-top: 14px; font-weight: 600; font-size: 15px; }
        label:first-of-type { margin-top: 0; }
        input { width: 100%; font-size: 16px; padding: 12px; margin-top: 6px; border: 1px solid #d6c9b5; border-radius: 10px; font-family: inherit; }
        button { width: 100%; margin-top: 20px; padding: 13px; border: 0; border-radius: 11px; background: #1e4a3a; color: #fff; font-size: 16px; font-weight: 700; cursor: pointer; font-family: inherit; }
        .error { color: #b00020; font-size: 14px; margin-top: 6px; }
    </style>
</head>
<body>
<main class="wrap">
    <div class="brand">Savannah Grill</div>
    <div class="card">
        <h1>Staff login</h1>
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')<div class="error">{{ $message }}</div>@enderror

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">
            @error('password')<div class="error">{{ $message }}</div>@enderror

            <button type="submit">Log in</button>
        </form>
    </div>
</main>
</body>
</html>
