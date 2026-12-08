@extends('layouts.store')

@section('title', 'Quên mật khẩu | TAMIE')

@section('content')
    <a href="{{ route('login') }}" class="d-inline-block mb-3">
        Quay lại đăng nhập
    </a>

    <section class="card admin-order-card mx-auto" style="max-width: 36rem;">
        <div class="card-body p-3 p-md-4">
            <h1 class="admin-orders-title">Quên mật khẩu</h1>
            <p>Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu.</p>

            @if (session('status'))
                <p class="alert alert-success" role="status">{{ session('status') }}</p>
            @endif

            <form action="{{ route('password.email') }}" method="POST">
                @csrf

                <div class="mb-3">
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
        </div>
    </section>
@endsection