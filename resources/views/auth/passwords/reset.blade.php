@extends('layouts.app')

@section('title', 'Set New Password | Inventory MS')

@section('content')
    <main class="ims-auth-card">
        <div class="ims-auth-brand">Inventory MS</div>
        <h1 class="ims-auth-title">Set new password</h1>
        <p class="ims-auth-subtitle">Choose a new password for your account.</p>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group {{ $errors->has('email') ? 'has-error' : '' }}">
                <label for="reset-email">Email address</label>
                <input id="reset-email" type="email" class="form-control" name="email" value="{{ $email ?? old('email') }}" required autofocus>
                @if ($errors->has('email'))
                    <span class="help-block" role="alert">{{ $errors->first('email') }}</span>
                @endif
            </div>

            <div class="form-group {{ $errors->has('password') ? 'has-error' : '' }}">
                <label for="reset-password">New password</label>
                <input id="reset-password" type="password" class="form-control" name="password" minlength="6" required>
                @if ($errors->has('password'))
                    <span class="help-block" role="alert">{{ $errors->first('password') }}</span>
                @endif
            </div>

            <div class="form-group">
                <label for="reset-password-confirm">Confirm new password</label>
                <input id="reset-password-confirm" type="password" class="form-control" name="password_confirmation" minlength="6" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="height: 40px;">Reset password</button>
        </form>
    </main>
@endsection
