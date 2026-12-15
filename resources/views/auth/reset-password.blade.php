@extends('layouts.auth')

@section('title', 'Đặt lại mật khẩu | TAMIE')

@section('auth-content')
    <h1>Đặt lại mật khẩu</h1>

    @if ($errors->any())
        <ul class="alert alert-danger ps-5" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('password.update') }}" method="POST" class="auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="reset-email" class="form-label">Email</label>
            <input id="reset-email" name="email" type="email"
                   class="form-control" value="{{ old('email', $email) }}"
                   autocomplete="email" required>
        </div>

        <div>
            <label for="reset-password" class="form-label">Mật khẩu mới</label>
            <input id="reset-password" name="password" type="password"
                   class="form-control" autocomplete="new-password"
                   minlength="8" required>
            <p class="form-text">Ít nhất 8 ký tự.</p>
        </div>

        <div>
            <label for="reset-confirmation" class="form-label">Nhập lại mật khẩu mới</label>
            <input id="reset-confirmation" name="password_confirmation" type="password"
                   class="form-control" autocomplete="new-password"
                   minlength="8" required>
        </div>

        <button type="submit" class="btn btn-tamie">Đặt lại mật khẩu</button>
    </form>
@endsection
