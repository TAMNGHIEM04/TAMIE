@extends('layouts.store')

@section('title', 'Tài khoản | TAMIE')
@section('main-class', 'account-main')

@section('content')
    <h1 class="admin-orders-title mb-4">Tài khoản của tôi</h1>

    @if ($user->role === 'customer')
        <section class="panel account-orders-link mb-4" aria-labelledby="account-orders-heading">
            <h2 id="account-orders-heading" class="h5 mb-0">Đơn hàng của tôi</h2>
            <a class="btn btn-tamie" href="{{ route('orders.index') }}">Xem đơn hàng</a>
        </section>
    @endif

    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <section class="card admin-order-card h-100">
                <div class="card-body p-3 p-md-4">
                    <h2 class="h5 mb-3">Thông tin cá nhân</h2>

                    @if (session('profile_success'))
                        <p class="alert alert-success" role="status">
                            {{ session('profile_success') }}
                        </p>
                    @endif

                    <p><strong>Email:</strong> {{ $user->email }}</p>

                    @if ($user->role === 'customer')
                        <form action="{{ route('account.profile.update') }}" method="POST">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label for="profile-name" class="form-label">Họ tên</label>
                                <input id="profile-name" name="name" class="form-control"
                                       value="{{ old('name', $user->name) }}"
                                       maxlength="255" autocomplete="name" required>

                                @error('name', 'profile')
                                    <p class="text-danger mt-2 mb-0" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-tamie">Lưu họ tên</button>
                        </form>
                    @else
                        <p class="mb-0"><strong>Họ tên:</strong> {{ $user->name }}</p>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-6">
            <section class="card admin-order-card h-100">
                <div class="card-body p-3 p-md-4">
                    <h2 class="h5 mb-3">Đổi mật khẩu</h2>

                    @if (session('password_success'))
                        <p class="alert alert-success" role="status">
                            {{ session('password_success') }}
                        </p>
                    @endif

                    @if ($errors->getBag('passwordChange')->any())
                        <ul class="alert alert-danger ps-5" role="alert">
                            @foreach ($errors->getBag('passwordChange')->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <form action="{{ route('account.password.update') }}" method="POST">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="current-password" class="form-label">
                                Mật khẩu hiện tại
                            </label>
                            <input id="current-password" name="current_password"
                                   type="password" class="form-control"
                                   autocomplete="current-password" required>
                        </div>

                        <div class="mb-3">
                            <label for="new-password" class="form-label">Mật khẩu mới</label>
                            <input id="new-password" name="password"
                                   type="password" class="form-control"
                                   autocomplete="new-password" minlength="8"
                                   aria-describedby="password-help" required>
                            <p id="password-help" class="form-text">Ít nhất 8 ký tự.</p>
                        </div>

                        <div class="mb-3">
                            <label for="confirm-password" class="form-label">
                                Nhập lại mật khẩu mới
                            </label>
                            <input id="confirm-password" name="password_confirmation"
                                   type="password" class="form-control"
                                   autocomplete="new-password" minlength="8" required>
                        </div>

                        <button type="submit" class="btn btn-tamie">Đổi mật khẩu</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
