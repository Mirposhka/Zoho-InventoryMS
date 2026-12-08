@extends('layouts.app')

@section('title', 'Reset Password | Inventory MS')

@section('content')
    <main class="ims-auth-card">
        <div class="ims-auth-brand">Inventory MS</div>
        <h1 class="ims-auth-title">Reset password</h1>
        <p class="ims-auth-subtitle">Enter your email and we will send a password reset link.</p>

        @if (session('status'))
            <div class="alert alert-success" role="status">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <div class="form-group {{ $errors->has('email') ? 'has-error' : '' }}">
                <label for="reset-email">Email address</label>
                <input id="reset-email" type="email" class="form-control" name="email" value="{{ old('email') }}" required autofocus>
                @if ($errors->has('email'))
                    <span class="help-block" role="alert">{{ $errors->first('email') }}</span>
                @endif
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="height: 40px;">Send reset link</button>

            <div class="ims-auth-footer">
                <a href="{{ route('login') }}">Back to sign in</a>
            </div>
        </form>
    </main>
@endsection
