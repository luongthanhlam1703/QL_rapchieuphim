@extends('layouts.staff')

@section('tieu_de', $tenVaiTro)

@section('noi_dung')
    <section class="panel">
        <span class="badge">{{ $vaiTro }}</span>
        <h2>Giao diện {{ $tenVaiTro }}</h2>
        <p class="muted">
            Đây là giao diện thô để test đăng nhập theo vai trò. Các chức năng nghiệp vụ riêng sẽ được mở rộng sau.
        </p>
    </section>

    <section class="panel">
        <h3>Thông tin đăng nhập</h3>
        <div class="grid">
            <div class="task">
                <h3>Nhân viên</h3>
                <p>{{ auth('staff')->user()->ho_ten }}</p>
            </div>
            <div class="task">
                <h3>Email</h3>
                <p>{{ auth('staff')->user()->email }}</p>
            </div>
            <div class="task">
                <h3>Vai trò</h3>
                <p>{{ $tenVaiTro }}</p>
            </div>
            <div class="task">
                <h3>Chi nhánh</h3>
                <p>{{ auth('staff')->user()->chiNhanh?->ten_chi_nhanh ?: 'Chưa gán chi nhánh' }}</p>
            </div>
        </div>
    </section>
@endsection
