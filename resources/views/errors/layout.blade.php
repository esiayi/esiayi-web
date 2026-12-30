<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · ESIAYI</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #111; background: #fff; }
        main { max-width: 28rem; padding: 2rem; text-align: center; }
        .mark { font-size: 1.375rem; font-weight: 700; letter-spacing: -0.02em; }
        h1 { margin: 2.5rem 0 0.5rem; font-size: 1.75rem; letter-spacing: -0.02em; }
        p { margin: 0; color: #52525b; line-height: 1.5; }
        a.btn { display: inline-block; margin-top: 2rem; padding: 0.75rem 1.25rem; border-radius: 0.5rem; background: #111; color: #fff; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <a href="/" class="mark" style="color: inherit; text-decoration: none;">ESIAYI</a>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a href="/" class="btn">Go to the home page</a>
    </main>
</body>
</html>
