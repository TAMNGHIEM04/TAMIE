@extends('layouts.auth')

@section('title', 'Đăng ký | TAMIE')

@section('auth-content')
    <a class="back-link auth-back" href="/">Về trang chủ TAMIE</a>
    <h1>Đăng ký tài khoản</h1>

    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <ul class="alert alert-danger ps-5" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('register') }}" method="POST" class="auth-form">
        @csrf

        <div>
            <label class="form-label" for="name">Họ tên</label>
            <input class="form-control" id="name" name="name" value="{{ old('name') }}" required>
        </div>

        <div>
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email"
                   value="{{ old('email') }}" required>
        </div>

        <div>
            <label class="form-label" for="password">Mật khẩu</label>
            <input class="form-control" type="password" id="password" name="password"
                   minlength="8" autocomplete="new-password" required>
        </div>

        <div>
            <label class="form-label" for="password_confirmation">Nhập lại mật khẩu</label>
            <input class="form-control" type="password" id="password_confirmation"
                   name="password_confirmation" autocomplete="new-password" required>
        </div>

        <button class="btn btn-tamie" type="submit">Đăng ký</button>
    </form>
@endsection
