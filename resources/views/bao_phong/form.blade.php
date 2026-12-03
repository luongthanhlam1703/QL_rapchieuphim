@extends('layouts.user')
@section('tieu_de', 'Đặt bao phòng chiếu')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bao-phong.css') }}">
@endpush
@section('noi_dung')
    <div class="bao-phong">
        <section class="panel">
            <h1>Đặt bao phòng chiếu</h1>
            <p>Chọn rạp và khung giờ mong muốn. Quản lý sẽ kiểm tra lịch phòng và gửi báo giá để bạn xác nhận.</p>
            @auth
                <p><a href="{{ route('baophong.index') }}">Đơn bao phòng của tôi</a></p>
            @endauth
            <form action="{{ route('baophong.store') }}" method="POST">
                @csrf
                <div class="bao-phong-grid">
                    <label>Loại khách
                        <select id="bao-phong-loai-khach" name="loai_khach" required>
                            <option value="ca_nhan" @selected(old('loai_khach') === 'ca_nhan')>Cá nhân</option>
                            <option value="to_chuc" @selected(old('loai_khach') === 'to_chuc')>Tổ chức</option>
                        </select>
                    </label>
                    <label>Tên tổ chức (nếu đặt cho tổ chức)
                        <input id="bao-phong-to-chuc" name="ten_to_chuc" value="{{ old('ten_to_chuc') }}" maxlength="180">
                    </label>
                    <label>Người liên hệ
                        <input name="nguoi_lien_he" value="{{ old('nguoi_lien_he', auth()->user()?->name) }}" autocomplete="name" maxlength="180" required>
                    </label>
                    <label>Email nhận thông tin
                        <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email" maxlength="254" required>
                    </label>
                    <label>Số điện thoại
                        <input type="tel" name="dien_thoai" value="{{ old('dien_thoai', auth()->user()?->so_dien_thoai) }}" autocomplete="tel" maxlength="24" required>
                    </label>
                    <label>Rạp
                        <select name="chi_nhanh_id" required>
                            <option value="">Chọn rạp</option>
                            @foreach ($chiNhanhs as $chiNhanh)
                                <option value="{{ $chiNhanh->id }}" @selected(old('chi_nhanh_id') == $chiNhanh->id)>{{ $chiNhanh->ten_chi_nhanh }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Giờ bắt đầu mong muốn
                        <input type="datetime-local" name="mong_muon_bat_dau" value="{{ old('mong_muon_bat_dau') }}" required>
                    </label>
                    <label>Giờ kết thúc mong muốn
                        <input type="datetime-local" name="mong_muon_ket_thuc" value="{{ old('mong_muon_ket_thuc') }}" required>
                    </label>
                    <label>Số khách dự kiến
                        <input type="number" name="so_khach" value="{{ old('so_khach') }}" min="1" max="1000" required>
                    </label>
                    <label>Cách thanh toán
                        <select name="cach_tra" required>
                            <option value="coc" @selected(old('cach_tra') === 'coc')>Đặt cọc trước</option>
                            <option value="toan_bo" @selected(old('cach_tra') === 'toan_bo')>Thanh toán toàn bộ</option>
                        </select>
                    </label>
                </div>
                <label>Phim hoặc dịch vụ mong muốn
                    <textarea name="yeu_cau" rows="4" maxlength="2000">{{ old('yeu_cau') }}</textarea>
                </label>
                <div class="actions"><button type="submit">Gửi yêu cầu đặt phòng</button></div>
            </form>
        </section>
    </div>
@endsection
@push('scripts')
    <script>
        const loaiKhachBaoPhong = document.getElementById('bao-phong-loai-khach');
        const tenToChucBaoPhong = document.getElementById('bao-phong-to-chuc');
        const capNhatTenToChuc = () => { tenToChucBaoPhong.required = loaiKhachBaoPhong.value === 'to_chuc'; };
        loaiKhachBaoPhong.addEventListener('change', capNhatTenToChuc);
        capNhatTenToChuc();
    </script>
@endpush
