@extends('layouts.auth')

@section('title', 'Đăng nhập | TAMIE')

@section('auth-content')
    <a class="back-link auth-back" href="/">Về trang chủ TAMIE</a>
    <h1>Đăng nhập</h1>

    @if (session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-5" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('login') }}" method="POST" class="auth-form">
        @csrf

        <div>
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email"
                   value="{{ old('email') }}" autocomplete="username" required>
        </div>

        <div>
            <label class="form-label" for="password">Mật khẩu</label>
            <input class="form-control" type="password" id="password" name="password"
                   autocomplete="current-password" required>
        </div>

        <a class="auth-recovery" href="{{ route('password.request') }}">Quên mật khẩu?</a>
        <button class="btn btn-tamie" type="submit">Đăng nhập</button>
    </form>

    <p class="auth-alternate"><a href="{{ route('register') }}">Tạo tài khoản mới</a></p>
@endsection
