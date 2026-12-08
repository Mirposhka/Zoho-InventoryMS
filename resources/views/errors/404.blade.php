<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 Not Found | Inventory MS</title>
    <link rel="stylesheet" href="{{ asset('assets/bower_components/bootstrap/dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ims.css') }}">
</head>
<body class="ims-auth-body">
    <main class="ims-auth-card" style="text-align: center;">
        <div class="ims-auth-brand">Error 404</div>
        <h1 class="ims-auth-title">Page not found</h1>
        <p class="ims-auth-subtitle">The page or record you requested could not be found.</p>
        <a href="{{ auth()->check() ? route('home') : route('login') }}" class="btn btn-primary">
            {{ auth()->check() ? 'Return to Dashboard' : 'Go to Sign in' }}
        </a>
    </main>
</body>
</html>
