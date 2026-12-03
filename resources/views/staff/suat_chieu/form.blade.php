@extends('layouts.manager')
@section('tieu_de', 'Thêm suất chiếu')
@section('noi_dung')
    <form method="POST" action="{{ route('staff.quanly.suatchieu.luu') }}" class="panel manager-form">
        @csrf
        <div class="form-wide mgr-notice" data-tone="info">
            <strong>{{ $chiNhanh->ten_chi_nhanh }}</strong>
            <p>Chọn phòng và sơ đồ ghế đã có. Chức năng này chỉ tạo suất chiếu; thay đổi cấu hình phòng thuộc quyền Admin.</p>
        </div>
        <div>
            <label for="phim_id">Phim</label>
            <select id="phim_id" name="phim_id" required>
                <option value="">Chọn phim</option>
                @foreach ($phims as $phim)
                    <option value="{{ $phim->id }}" @selected((int) old('phim_id') === $phim->id)>{{ $phim->ten_phim }} · {{ $phim->thoi_luong }} phút</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="phong_chieu_id">Phòng chiếu</label>
            <select id="phong_chieu_id" name="phong_chieu_id" required>
                <option value="">Chọn phòng đang hoạt động</option>
                @foreach ($phongChieus as $phong)
                    <option value="{{ $phong->id }}" @selected((int) old('phong_chieu_id', $phongChieuId) === $phong->id)>{{ $phong->ten_phong }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="ngay_chieu">Ngày chiếu</label>
            <input id="ngay_chieu" name="ngay_chieu" type="date" value="{{ old('ngay_chieu', $ngayChieu) }}" required>
        </div>
        <div>
            <label for="gio_bat_dau">Giờ bắt đầu</label>
            <input id="gio_bat_dau" name="gio_bat_dau" type="time" value="{{ old('gio_bat_dau') }}" required>
        </div>
        <div>
            <label for="gio_ket_thuc">Giờ kết thúc</label>
            <input id="gio_ket_thuc" name="gio_ket_thuc" type="time" value="{{ old('gio_ket_thuc') }}" required>
            <p class="muted">Giờ kết thúc phải sau giờ bắt đầu trong cùng ngày. Giữ ít nhất 15 phút dọn phòng giữa hai suất.</p>
        </div>
        <div>
            <label for="gia_ve_goc">Giá ghế thường (VND)</label>
            <input id="gia_ve_goc" name="gia_ve_goc" type="number" min="0" step="1000" value="{{ old('gia_ve_goc') }}" required>
        </div>
        <div>
            <label for="gia_ve_doi">Giá ghế đôi (VND)</label>
            <input id="gia_ve_doi" name="gia_ve_doi" type="number" min="0" step="1000" value="{{ old('gia_ve_doi') }}" required>
        </div>
        <div>
            <label for="dinh_dang">Định dạng</label>
            <select id="dinh_dang" name="dinh_dang">
                @foreach ($dinhDangs as $value => $label)<option value="{{ $value }}" @selected(old('dinh_dang', '2D') === $value)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="ngon_ngu_hien_thi">Ngôn ngữ hiển thị</label>
            <select id="ngon_ngu_hien_thi" name="ngon_ngu_hien_thi">
                @foreach ($ngonNguHienThis as $value => $label)<option value="{{ $value }}" @selected(old('ngon_ngu_hien_thi', 'Phụ đề Việt') === $value)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="form-wide">
            <label for="ghi_chu">Ghi chú</label>
            <textarea id="ghi_chu" name="ghi_chu" rows="3" maxlength="255">{{ old('ghi_chu') }}</textarea>
        </div>
        @if ($phims->isEmpty() || $phongChieus->isEmpty())
            <div class="form-wide mgr-notice" data-tone="warn">Chưa có phim được phép lập suất hoặc phòng đang hoạt động. Vui lòng liên hệ Admin cập nhật danh mục.</div>
        @endif
        <div class="actions">
            <button class="btn-primary" type="submit" @disabled($phims->isEmpty() || $phongChieus->isEmpty())>Thêm suất chiếu</button>
            <a href="{{ route('staff.quanly.suatchieu.index') }}">Quay lại lịch chiếu</a>
        </div>
    </form>
@endsection
