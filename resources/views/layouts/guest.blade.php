@extends('layouts.user')

@section('body_class', 'auth-page')

@push('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endpush

@section('noi_dung')
    @php
        [$authTitle, $authDescription] = match (request()->route()?->getName()) {
            'register' => ['Đăng ký tài khoản', 'Tạo tài khoản để lưu phim yêu thích và quản lý vé của bạn.'],
            'password.request' => ['Quên mật khẩu', 'Nhập email đã đăng ký để nhận liên kết khôi phục mật khẩu.'],
            'password.reset' => ['Đặt lại mật khẩu', 'Tạo mật khẩu mới để tiếp tục trải nghiệm CineViet.'],
            'password.confirm' => ['Xác nhận mật khẩu', 'Xác nhận danh tính của bạn trước khi tiếp tục.'],
            'verification.notice' => ['Xác minh email', 'Hoàn tất xác minh để nhận thông tin vé qua email.'],
            default => ['Chào mừng trở lại', 'Đăng nhập CineViet để đặt vé và lưu giữ những trải nghiệm điện ảnh.'],
        };
    @endphp
    @section('tieu_de', $authTitle)
    <div class="auth-shell">
        <section class="auth-story" aria-label="CineViet Cinemas">
            <span class="page-eyebrow">CINEVIET CINEMAS</span>
            <h2>Mỗi bộ phim,<br>một trải nghiệm mới.</h2>
            <p>Chọn phim hay, tìm ghế yêu thích và hẹn nhau tại rạp.</p>
            <a href="{{ route('phim.danh_sach') }}">Khám phá phim →</a>
        </section>
        <section class="auth-card" aria-labelledby="auth-title">
            <div class="auth-card-head">
                <span class="page-eyebrow">TÀI KHOẢN CINEVIET</span>
                <h1 id="auth-title">{{ $authTitle }}</h1>
                <p>{{ $authDescription }}</p>
            </div>
            <div class="auth-card-body">{{ $slot }}</div>
            @guest
                <div class="auth-card-foot">
                    @if (request()->routeIs('register'))
                        Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a>
                    @else
                        Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a>
                    @endif
                </div>
            @endguest
        </section>
    </div>
@endsection
