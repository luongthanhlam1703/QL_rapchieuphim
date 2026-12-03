@extends('layouts.manager')
@section('tieu_de', 'Xử lý đơn bao phòng')
@section('noi_dung')
    <link rel="stylesheet" href="{{ asset('css/bao-phong.css') }}">
    <div class="bao-phong">
        <a href="{{ route('staff.quanly.baophong.index') }}">Quay lại danh sách đơn bao phòng</a>
        <section class="panel">
            <h2>{{ $don->ma_don }} · {{ $don->trangThaiHienThi() }}</h2>
            <dl class="bao-phong-grid">
                <div><dt>Đại diện</dt><dd>{{ $don->nguoi_lien_he }}@if ($don->ten_to_chuc) · {{ $don->ten_to_chuc }}@endif</dd></div>
                <div><dt>Liên hệ</dt><dd>{{ $don->dien_thoai }}<br>{{ $don->email }}</dd></div>
                <div><dt>Số khách</dt><dd>{{ $don->so_khach }}</dd></div>
                <div><dt>Giờ mong muốn</dt><dd>{{ $don->mong_muon_bat_dau->format('d/m/Y H:i') }}–{{ $don->mong_muon_ket_thuc->format('H:i') }}</dd></div>
                <div><dt>Cách thanh toán</dt><dd>{{ $don->cach_tra === 'coc' ? 'Đặt cọc trước' : 'Thanh toán toàn bộ' }}</dd></div>
                @if ($don->phongChieu)
                    <div><dt>Phòng và giờ được đề xuất</dt><dd>{{ $don->phongChieu->ten_phong }} · {{ $don->bat_dau->format('d/m/Y H:i') }}–{{ $don->ket_thuc->format('H:i') }}</dd></div>
                    <div><dt>Hạn giữ phòng</dt><dd>{{ $don->han_thanh_toan->format('d/m/Y H:i') }}</dd></div>
                @endif
            </dl>
            @if ($don->yeu_cau)<p><strong>Yêu cầu của khách</strong><br>{{ $don->yeu_cau }}</p>@endif
            @if ($don->phan_hoi)<p><strong>Phản hồi của rạp</strong><br>{{ $don->phan_hoi }}</p>@endif
            @if ($don->don_doan_luc)<p>Đã đón đoàn lúc {{ $don->don_doan_luc->format('d/m/Y H:i') }}.</p>@endif
        </section>
        @if ($don->trang_thai === 'cho_duyet')
            <section class="panel">
                <h2>Báo giá và giữ phòng</h2>
                @if ($phongs->isEmpty())
                    <p>Chi nhánh hiện không có phòng hoạt động đủ sức chứa.</p>
                @else
                    <form action="{{ route('staff.quanly.baophong.baogia', $don) }}" method="POST">
                        @csrf
                        <div class="bao-phong-grid">
                            <label>Phòng
                                <select name="phong_chieu_id" required>
                                    <option value="">Chọn phòng</option>
                                    @foreach ($phongs as $phong)
                                        <option value="{{ $phong->id }}" @selected(old('phong_chieu_id') == $phong->id)>{{ $phong->ten_phong }} · {{ $phong->suc_chua }} khách</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Bắt đầu<input type="datetime-local" name="bat_dau" value="{{ old('bat_dau', $don->mong_muon_bat_dau->format('Y-m-d\TH:i')) }}" required></label>
                            <label>Kết thúc<input type="datetime-local" name="ket_thuc" value="{{ old('ket_thuc', $don->mong_muon_ket_thuc->format('Y-m-d\TH:i')) }}" required></label>
                            <label>Hạn thanh toán lần đầu<input type="datetime-local" name="han_thanh_toan" value="{{ old('han_thanh_toan') }}" required></label>
                            <label>Tổng tiền (đ)<input type="number" name="tong_tien" value="{{ old('tong_tien') }}" min="1" max="1000000000" required></label>
                            @if ($don->cach_tra === 'coc')
                                <label>Tiền cọc (đ)<input type="number" name="tien_coc" value="{{ old('tien_coc') }}" min="1" max="999999999" required></label>
                            @endif
                        </div>
                        <label>Ghi chú báo giá<textarea name="phan_hoi" rows="3" maxlength="2000">{{ old('phan_hoi') }}</textarea></label>
                        <div class="actions"><button class="btn-primary" type="submit">Gửi báo giá và tạo lệnh</button></div>
                    </form>
                @endif
            </section>
        @endif

        @if ($don->thanhToans->isNotEmpty())
            <section class="panel">
                <h2>Lệnh thanh toán</h2>
                <p>Tổng {{ number_format($don->tong_tien, 0, ',', '.') }} đ · Đã thu {{ number_format($don->da_thu, 0, ',', '.') }} đ
                    @if ($don->trang_thai !== 'da_huy') · Còn phải trả {{ number_format($don->tong_tien - $don->da_thu, 0, ',', '.') }} đ @endif
                    · {{ $don->chap_nhan_luc ? 'Khách đã đồng ý báo giá' : 'Chờ khách đồng ý báo giá' }}</p>
                @if ($don->trang_thai === 'da_huy' && $don->da_thu)
                    <p>Đã hoàn {{ number_format($don->da_hoan, 0, ',', '.') }} đ @if ($don->ma_hoan_tien) · Chứng từ {{ $don->ma_hoan_tien }} @endif</p>
                @endif
                @foreach ($don->thanhToans as $lenh)
                    <article class="thu">
                        <strong>{{ $lenh->tenKhoanThu() }} · {{ number_format($lenh->so_tien, 0, ',', '.') }} đ</strong>
                        @if ($lenh->da_thu_luc)
                            <div>Đã thu lúc {{ $lenh->da_thu_luc->format('d/m/Y H:i') }} · Biên lai {{ $don->ma_don }}-{{ $lenh->id }}</div>
                        @elseif ($lenh->canDoiSoatGiaoDichHienTai())
                            <div>Cần đối soát VNPAY · Tham chiếu {{ $lenh->ma_online }} @if ($lenh->ma_giao_dich) · Giao dịch {{ $lenh->ma_giao_dich }} @endif</div>
                            @include('staff.bao_phong._doi_soat', ['thamChieu' => $lenh->ma_online, 'chiHoan' => false])
                        @elseif ($lenh->ma_online)
                            <div>Đang chờ VNPAY xác nhận.</div>
                        @else
                            <div>{{ $don->chap_nhan_luc ? 'Chờ thanh toán online hoặc tại quầy' : 'Chờ khách đồng ý báo giá' }}</div>
                        @endif
                        @foreach ($lenh->doiSoats as $ketQua)
                            <p>{{ $ketQua->ma_online }} · {{ \App\Models\DoiSoatBaoPhong::KET_QUA[$ketQua->ket_qua] }} · Chứng từ {{ $ketQua->ma_chung_tu }} · {{ $ketQua->ghi_chu }}</p>
                            @if ($ketQua->da_hoan_phat_sinh_luc)
                                <p>Đã hoàn giao dịch phát sinh · Chứng từ {{ $ketQua->chung_tu_hoan_phat_sinh }} · {{ $ketQua->ghi_chu_hoan_phat_sinh }}</p>
                            @elseif ($ketQua->phat_sinh_luc)
                                <p>VNPAY báo thu sau đối soát · Giao dịch {{ $ketQua->ma_giao_dich_phat_sinh }}</p>
                                @include('staff.bao_phong._doi_soat', ['thamChieu' => $ketQua->ma_online, 'chiHoan' => true])
                            @endif
                        @endforeach
                    </article>
                @endforeach
            </section>
        @endif

        @php
            $thaoTac = match (true) {
                $don->trang_thai === 'cho_duyet' => ['tu_choi', 'Từ chối yêu cầu'],
                in_array($don->trang_thai, ['cho_thanh_toan', 'da_xac_nhan'], true) && $don->bat_dau->isFuture() && ! $don->don_doan_luc && ! $don->thanhToans->contains(fn ($lenh) => ! $lenh->da_thu_luc && $lenh->ma_online) => ['da_huy', $don->da_thu ? 'Hủy đơn và ghi nhận hoàn tiền' : 'Hủy báo giá'],
                $don->trang_thai === 'da_xac_nhan' && $don->don_doan_luc && $don->ket_thuc->isPast() => ['hoan_thanh', 'Đánh dấu hoàn thành'],
                default => null,
            };
        @endphp
        @if ($thaoTac)
            <section class="panel">
                <h2>{{ $thaoTac[1] }}</h2>
                <form action="{{ route('staff.quanly.baophong.trangthai', $don) }}" method="POST">
                    @csrf
                    <input type="hidden" name="trang_thai" value="{{ $thaoTac[0] }}">
                    @if ($thaoTac[0] !== 'hoan_thanh')
                        <label>Lý do<textarea name="phan_hoi" rows="3" maxlength="2000" required></textarea></label>
                    @endif
                    @if ($thaoTac[0] === 'da_huy' && $don->da_thu)
                        <p>Nhập số tiền rạp đã hoàn theo điều kiện báo giá. Chọn 0 nếu không hoàn.</p>
                        <div class="bao-phong-grid">
                            <label>Số tiền đã hoàn (đ)<input type="number" name="da_hoan" min="0" max="{{ $don->da_thu }}" required></label>
                            <label>Mã chứng từ hoàn tiền<input name="ma_hoan_tien" maxlength="80"></label>
                        </div>
                    @endif
                    <div class="actions"><button type="submit">{{ $thaoTac[1] }}</button></div>
                </form>
            </section>
        @endif
    </div>
@endsection
