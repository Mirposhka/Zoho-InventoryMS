<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Forbidden | Inventory MS</title>
    <link rel="stylesheet" href="{{ asset('assets/bower_components/bootstrap/dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ims.css') }}">
</head>
<body class="ims-auth-body">
    <main class="ims-auth-card" style="text-align: center;">
        <div class="ims-auth-brand">Error 403</div>
        <h1 class="ims-auth-title">Access denied</h1>
        <p class="ims-auth-subtitle">Your account does not have permission to view this page.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">Return to Dashboard</a>
    </main>
</body>
</html>
