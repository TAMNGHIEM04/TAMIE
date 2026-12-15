@extends('layouts.store')

@section('main-class', 'auth-main')

@section('content')
    <div class="auth-layout">
        <div class="auth-visual">
            <img src="{{ asset('images/tamie-demo-outer-09-1.webp') }}" alt="" width="720" height="900">
            <div class="auth-welcome">
                <p>Chào mừng đến với</p>
                <span>TAMIE</span>
            </div>
        </div>
        <div class="auth-panel">
            <div class="auth-content">
                @yield('auth-content')
            </div>
        </div>
    </div>
@endsection
