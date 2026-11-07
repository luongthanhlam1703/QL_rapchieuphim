@extends('layouts.staff')

@section('tieu_de', 'Báo lỗi kỹ thuật')

@section('noi_dung')
    <div class="panel">
        <span class="badge">Báo lỗi mới</span>
        <h2>Ghi nhận sự cố phòng/ghế</h2>
        <p class="muted">Báo lỗi sẽ được gửi cho Quản lý xác nhận. Phòng vẫn hoạt động cho đến khi Quản lý tạm dừng.</p>
    </div>

    <form method="POST" action="{{ route('staff.kythuat.luu') }}" class="panel">
        @csrf
        <div>
            <label>Phòng chiếu</label><br>
            <select name="phong_chieu_id" required>
                <option value="">Chọn phòng</option>
                @foreach ($phongChieus as $phong)
                    <option value="{{ $phong->id }}" {{ old('phong_chieu_id') == $phong->id ? 'selected' : '' }}>
                        {{ $phong->chiNhanh->ten_chi_nhanh }} - {{ $phong->ten_phong }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label>Ghế lỗi</label><br>
            <select name="ghe_id">
                <option value="">Lỗi toàn phòng/không gắn ghế</option>
                @foreach ($ghes as $ghe)
                    <option value="{{ $ghe->id }}" {{ old('ghe_id') == $ghe->id ? 'selected' : '' }}>
                        {{ $ghe->phongChieu->ten_phong }} - {{ $ghe->ky_hieu_ghe }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label>Tiêu đề</label><br>
            <input type="text" name="tieu_de" value="{{ old('tieu_de') }}" required placeholder="VD: Ghế A1 bị hỏng">
        </div>

        <div>
            <label>Mức độ</label><br>
            <select name="muc_do" required>
                <option value="nhe" {{ old('muc_do') === 'nhe' ? 'selected' : '' }}>Nhẹ</option>
                <option value="vua" {{ old('muc_do', 'vua') === 'vua' ? 'selected' : '' }}>Vừa</option>
                <option value="nang" {{ old('muc_do') === 'nang' ? 'selected' : '' }}>Nặng</option>
            </select>
        </div>

        <div>
            <label>Mô tả</label><br>
            <textarea name="mo_ta" rows="4" style="width:100%; max-width:620px; padding:8px; border:1px solid #cbd5e1; border-radius:6px;">{{ old('mo_ta') }}</textarea>
        </div>

        <div class="actions">
            <button class="btn-primary" type="submit">Gửi báo lỗi</button>
            <a href="{{ route('staff.ky_thuat') }}">Quay lại</a>
        </div>
    </form>
@endsection
