<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | Inventory MS</title>
    <link rel="stylesheet" href="{{ asset('assets/bower_components/bootstrap/dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ims.css') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('assets/img/favicon.png') }}">
</head>
<body class="ims-auth-body">
    <main class="ims-auth-card">
        <div class="ims-auth-brand">Inventory MS</div>
        <h1 class="ims-auth-title">Sign in</h1>
        <p class="ims-auth-subtitle">Enter your account credentials to continue.</p>

        @if (session('status'))
            <div class="alert alert-success" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="form-group {{ $errors->has('email') ? 'has-error' : '' }}">
                <label for="signin-email">Email address</label>
                <input type="email"
                       name="email"
                       id="signin-email"
                       class="form-control"
                       value="{{ old('email') }}"
                       autocomplete="email"
                       required
                       autofocus
                       placeholder="name@company.com">
            </div>

            <div class="form-group {{ $errors->has('password') ? 'has-error' : '' }}">
                <label for="signin-password">Password</label>
                <input type="password"
                       name="password"
                       id="signin-password"
                       class="form-control"
                       autocomplete="current-password"
                       required
                       placeholder="Enter your password">
            </div>

            <div class="checkbox" style="margin: 14px 0 18px;">
                <label for="remember">
                    <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    Remember me
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="height: 40px;">Sign in</button>

            @if (Route::has('password.request'))
                <div class="ims-auth-footer">
                    <a href="{{ route('password.request') }}">Forgot password?</a>
                </div>
            @endif
        </form>
    </main>
</body>
</html>
