@extends('layouts.auth')

@section('title', 'Quên mật khẩu | TAMIE')

@section('auth-content')
    <a href="{{ route('login') }}" class="back-link auth-back">Quay lại đăng nhập</a>
    <h1>Quên mật khẩu</h1>
    <p class="auth-instructions">Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu.</p>

    @if (session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif

    <form action="{{ route('password.email') }}" method="POST" class="auth-form">
        @csrf

        <div>
            <label for="reset-request-email" class="form-label">Email</label>
            <input id="reset-request-email" name="email" type="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" autocomplete="email" required>

            @error('email')
                <p class="invalid-feedback" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn btn-tamie">Gửi liên kết</button>
    </form>
@endsection
