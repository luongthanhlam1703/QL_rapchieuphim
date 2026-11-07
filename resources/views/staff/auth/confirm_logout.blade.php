@extends('layouts.staff')

@section('tieu_de', 'Xác nhận đăng xuất')

@section('noi_dung')
    <section class="panel">
        <h1>Xác nhận đăng xuất</h1>
        <p>Phiên xác thực của trang trước đã hết hạn. Nhấn nút bên dưới để đăng xuất an toàn.</p>
        <form method="POST" action="{{ route('staff.logout') }}">
            @csrf
            <div class="actions">
                <button class="btn btn-primary" type="submit">Đăng xuất</button>
                <a class="btn" href="{{ route('staff.dashboard') }}">Tiếp tục làm việc</a>
            </div>
        </form>
    </section>
@endsection
