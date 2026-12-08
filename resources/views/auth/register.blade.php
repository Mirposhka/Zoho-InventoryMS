@extends('layouts.master')

@section('title', 'Add User | Inventory MS')

@section('content')
    <div class="box" style="max-width: 640px;">
        <div class="ims-page-header">
            <div>
                <h1 class="ims-page-title">Add System User</h1>
                <p class="ims-page-subtitle">Create a new administrator or staff account.</p>
            </div>
            <a href="{{ route('user.index') }}" class="btn btn-default">Back to Users</a>
        </div>

        <div class="box-body">
            <form method="POST" action="{{ route('register') }}">
                @csrf

                <div class="form-group {{ $errors->has('name') ? 'has-error' : '' }}">
                    <label for="register-name">Full Name</label>
                    <input type="text" id="register-name" name="name" class="form-control" value="{{ old('name') }}" required autofocus>
                    @if ($errors->has('name'))
                        <span class="help-block" role="alert">{{ $errors->first('name') }}</span>
                    @endif
                </div>

                <div class="form-group {{ $errors->has('email') ? 'has-error' : '' }}">
                    <label for="register-email">Email Address</label>
                    <input type="email" id="register-email" name="email" class="form-control" value="{{ old('email') }}" required>
                    @if ($errors->has('email'))
                        <span class="help-block" role="alert">{{ $errors->first('email') }}</span>
                    @endif
                </div>

                <div class="form-group {{ $errors->has('role') ? 'has-error' : '' }}">
                    <label for="register-role">Role</label>
                    <select id="register-role" name="role" class="form-control" required>
                        <option value="staff" {{ old('role', 'staff') === 'staff' ? 'selected' : '' }}>Staff</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                    @if ($errors->has('role'))
                        <span class="help-block" role="alert">{{ $errors->first('role') }}</span>
                    @endif
                </div>

                <div class="form-group {{ $errors->has('password') ? 'has-error' : '' }}">
                    <label for="register-password">Password</label>
                    <input type="password" id="register-password" name="password" class="form-control" minlength="6" required>
                    @if ($errors->has('password'))
                        <span class="help-block" role="alert">{{ $errors->first('password') }}</span>
                    @endif
                </div>

                <div class="form-group">
                    <label for="register-password-confirm">Confirm Password</label>
                    <input type="password" id="register-password-confirm" name="password_confirmation" class="form-control" minlength="6" required>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">Create User</button>
                    <a href="{{ route('user.index') }}" class="btn btn-default">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
