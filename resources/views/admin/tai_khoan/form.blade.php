@extends('layouts.admin')

@section('title', $taiKhoan ? 'Sửa tài khoản' : 'Thêm tài khoản')
@section('page_title', 'Quản lý tài khoản')

@push('styles')
<style>
    .account-form { max-width: 900px; margin: 0 auto; } .form-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
    .form-head h2 { margin: 0; font-size: 22px; } .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; padding: 20px; background: #fff; border: 1px solid #e5e7eb; }
    .field { display: grid; gap: 7px; } .field.full { grid-column: 1 / -1; } .field label { font-weight: 800; }
    .field input, .field select { width: 100%; min-height: 42px; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; font: inherit; }
    .hint { margin: 0; color: #64748b; font-size: 12px; } .form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
    .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 8px 14px; border: 0; border-radius: 6px; background: #e5e7eb; color: #111827; font-weight: 800; text-decoration: none; cursor: pointer; } .btn-primary { background: #f5b301; }
    [hidden] { display: none !important; } @media (max-width: 720px) { .form-grid { grid-template-columns: 1fr; } .field.full { grid-column: auto; } }
</style>
@endpush

@section('content')
@php
    $laKhachHang = $loaiTaiKhoan === 'khach_hang';
    $tenHienTai = $laKhachHang ? $taiKhoan?->name : $taiKhoan?->ho_ten;
@endphp
<section class="account-form">
    <div class="form-head"><h2>{{ $taiKhoan ? 'Sửa tài khoản' : 'Thêm tài khoản' }}</h2><a class="btn" href="{{ route('admin.taikhoan.index') }}">Quay lại</a></div>
    <form method="POST" action="{{ $action }}">@csrf @if ($method !== 'POST') @method($method) @endif
        <div class="form-grid">
            <div class="field full"><label for="loai_tai_khoan">Loại tài khoản *</label>
                @if ($taiKhoan)<input value="{{ $laKhachHang ? 'Khách hàng' : 'Nhân viên' }}" disabled>@else
                <select id="loai_tai_khoan" name="loai_tai_khoan"><option value="nhan_vien" @selected(old('loai_tai_khoan', $loaiTaiKhoan) === 'nhan_vien')>Nhân viên</option><option value="khach_hang" @selected(old('loai_tai_khoan', $loaiTaiKhoan) === 'khach_hang')>Khách hàng</option></select>@endif
            </div>

            <div class="field customer-field" @if (! $laKhachHang) hidden @endif><label for="username">Tên đăng nhập *</label><input id="username" name="username" value="{{ old('username', $laKhachHang ? $taiKhoan?->username : '') }}" @required($laKhachHang)></div>
            <div class="field"><label for="account_name">Họ và tên *</label><input id="account_name" name="{{ $laKhachHang ? 'name' : 'ho_ten' }}" value="{{ old($laKhachHang ? 'name' : 'ho_ten', $tenHienTai) }}" required></div>
            <div class="field"><label for="email">Email *</label><input id="email" type="email" name="email" value="{{ old('email', $taiKhoan?->email) }}" required></div>
            <div class="field"><label for="so_dien_thoai">Số điện thoại</label><input id="so_dien_thoai" name="so_dien_thoai" value="{{ old('so_dien_thoai', $taiKhoan?->so_dien_thoai) }}"></div>
            <div class="field"><label for="password">Mật khẩu</label><input id="password" type="password" name="password" minlength="6" @required(! $taiKhoan && $laKhachHang)><p class="hint" id="password-hint">{{ $taiKhoan ? 'Để trống nếu không đổi mật khẩu.' : ($laKhachHang ? 'Tối thiểu 6 ký tự.' : 'Để trống để dùng mật khẩu mặc định 123456; mật khẩu tự nhập tối thiểu 6 ký tự.') }}</p></div>
            <div class="field"><label for="password_confirmation">Xác nhận mật khẩu</label><input id="password_confirmation" type="password" name="password_confirmation" @required(! $taiKhoan && $laKhachHang)></div>

            <div class="field staff-field" @if ($laKhachHang) hidden @endif><label for="vai_tro">Vai trò *</label><select id="vai_tro" name="vai_tro">@foreach ($vaiTros as $key => $label)<option value="{{ $key }}" @selected(old('vai_tro', $laKhachHang ? '' : $taiKhoan?->vai_tro) === $key)>{{ $label }}</option>@endforeach</select></div>
            <div class="field staff-field" @if ($laKhachHang) hidden @endif><label for="chi_nhanh_id">Chi nhánh</label><select id="chi_nhanh_id" name="chi_nhanh_id"><option value="">Toàn hệ thống (chỉ dành cho Chủ)</option>@foreach ($chiNhanhs as $chiNhanh)<option value="{{ $chiNhanh->id }}" @selected((string) old('chi_nhanh_id', $laKhachHang ? '' : $taiKhoan?->chi_nhanh_id) === (string) $chiNhanh->id)>{{ $chiNhanh->ten_chi_nhanh }}</option>@endforeach</select><p class="hint">Quản lý và nhân viên bắt buộc phải thuộc một chi nhánh.</p></div>
            <div class="field staff-field full" @if ($laKhachHang) hidden @endif><label for="trang_thai">Trạng thái *</label><select id="trang_thai" name="trang_thai"><option value="dang_lam" @selected(old('trang_thai', $laKhachHang ? 'dang_lam' : ($taiKhoan?->trang_thai ?: 'dang_lam')) === 'dang_lam')>Đang làm</option><option value="da_nghi" @selected(old('trang_thai', $laKhachHang ? '' : $taiKhoan?->trang_thai) === 'da_nghi')>Đã nghỉ</option></select></div>
        </div>
        <div class="form-actions"><a class="btn" href="{{ route('admin.taikhoan.index') }}">Hủy</a><button class="btn btn-primary" type="submit">{{ $taiKhoan ? 'Lưu thay đổi' : 'Thêm tài khoản' }}</button></div>
    </form>
</section>
@endsection

@push('scripts')
<script>
    (() => {
        const type = document.getElementById('loai_tai_khoan');
        if (!type) return;
        const nameInput = document.getElementById('account_name');
        const toggle = () => {
            const customer = type.value === 'khach_hang';
            document.querySelectorAll('.customer-field').forEach((el) => el.hidden = !customer);
            document.querySelectorAll('.staff-field').forEach((el) => el.hidden = customer);
            document.getElementById('username').required = customer;
            nameInput.name = customer ? 'name' : 'ho_ten';
            document.getElementById('password').required = customer;
            document.getElementById('password_confirmation').required = customer;
            document.getElementById('password-hint').textContent = customer
                ? 'Tối thiểu 6 ký tự.'
                : 'Để trống để dùng mật khẩu mặc định 123456; mật khẩu tự nhập tối thiểu 6 ký tự.';
        };
        type.addEventListener('change', toggle);
        toggle();
    })();
</script>
@endpush
