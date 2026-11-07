@extends('layouts.staff')

@section('tieu_de', $nhanVien->exists ? 'Sửa nhân viên chi nhánh' : 'Thêm nhân viên chi nhánh')

@section('noi_dung')
    @include('staff.quan_ly._menu')

    <form method="POST" action="{{ $action }}" class="panel manager-form">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="form-heading form-wide"><h2>Thông tin nhân viên</h2><p class="muted">Quản lý thông tin tài khoản và vai trò làm việc tại chi nhánh.</p></div>

        @if ($errors->any() && auth('staff')->user()?->vai_tro !== 'quan_ly')
            <div class="alert form-wide" style="margin-bottom:16px;color:#991b1b;background:#fee2e2;border:1px solid #fecaca;padding:12px;border-radius:8px">
                <strong>Vui lòng kiểm tra lại thông tin.</strong>
                <ul style="margin:8px 0 0 18px">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div>
            <label for="ho_ten">Họ tên</label><br>
            <input id="ho_ten" type="text" name="ho_ten" value="{{ old('ho_ten', $nhanVien->ho_ten) }}" required>
        </div>
        <div>
            <label for="email">Email</label><br>
            <input id="email" type="email" name="email" value="{{ old('email', $nhanVien->email) }}" required>
        </div>
        <div>
            <label for="password">{{ $nhanVien->exists ? 'Mật khẩu mới' : 'Mật khẩu' }}</label><br>
            <input id="password" type="password" name="password" minlength="6" placeholder="{{ $nhanVien->exists ? 'Để trống nếu không đổi' : 'Để trống: mặc định 123456' }}">
            @if ($nhanVien->exists)
                <p class="muted">Chỉ nhập mật khẩu mới khi cần đặt lại.</p>
            @else
                <p class="muted">Để trống để dùng mật khẩu mặc định 123456; mật khẩu tự nhập tối thiểu 6 ký tự.</p>
            @endif
        </div>
        <div>
            <label for="so_dien_thoai">Số điện thoại</label><br>
            <input id="so_dien_thoai" type="text" name="so_dien_thoai" value="{{ old('so_dien_thoai', $nhanVien->so_dien_thoai) }}">
        </div>
        <div>
            <label for="vai_tro">Vai trò</label><br>
            <select id="vai_tro" name="vai_tro" required>
                @foreach ($vaiTros as $key => $label)
                    <option value="{{ $key }}" {{ old('vai_tro', $nhanVien->vai_tro) === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="trang_thai">Trạng thái</label><br>
            <select id="trang_thai" name="trang_thai" required>
                <option value="dang_lam" {{ old('trang_thai', $nhanVien->trang_thai ?: 'dang_lam') === 'dang_lam' ? 'selected' : '' }}>Đang làm</option>
                <option value="da_nghi" {{ old('trang_thai', $nhanVien->trang_thai) === 'da_nghi' ? 'selected' : '' }}>Đã nghỉ</option>
            </select>
        </div>

        <div class="actions">
            <button class="btn-primary" type="submit">Lưu</button>
            <a href="{{ route('staff.quanly.nhanvien.danhsach') }}">Quay lại</a>
        </div>
    </form>
@endsection
