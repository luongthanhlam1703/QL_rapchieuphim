@extends('layouts.user')

@section('body_class', 'flow-page ticket-detail-page')

@section('tieu_de', 'Chi tiết vé')

@push('page_styles')
    <link rel="stylesheet" href="{{ asset('css/ticket-detail.css') }}?v={{ filemtime(public_path('css/ticket-detail.css')) }}">
@endpush

@push('scripts')
    <script type="module" src="{{ asset('js/ticket-cancellation.js') }}?v={{ filemtime(public_path('js/ticket-cancellation.js')) }}"></script>
@endpush

@section('noi_dung')
    @php
        $suatChieu = $ve->suatChieu;
        $phongChieu = $suatChieu?->phongChieu;
        $chiNhanh = $phongChieu?->chiNhanh;
        $comboLines = $ve->veCombos ?? collect();
        $tongCombo = (int) ($ve->bill_tien_combo ?? $comboLines->sum(fn ($veCombo) => (int) $veCombo->don_gia * (int) $veCombo->so_luong));
        $tongVe = (int) ($ve->bill_tien_ve ?? max(0, (int) $ve->tong_tien - $tongCombo));
        $tienGiam = (int) ($ve->bill_tien_giam ?? 0);
        $tongTien = (int) ($ve->bill_tong_tien ?? $ve->tong_tien);
        $maDatVe = $ve->ma_dat_ve ?: $ve->ma_ve;
        $ngayGiaoDich = $ve->bill_ngay_giao_dich ? \Carbon\Carbon::parse($ve->bill_ngay_giao_dich)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y - H:i') : '';
        $ngayChieu = $ve->bill_ngay_chieu ?: $suatChieu?->ngay_chieu;
        $gioChieu = $ve->bill_gio_chieu ?: $suatChieu?->gio_bat_dau;
        $gheNgoi = $ve->bill_ghe_ngoi ?: $ve->ghe?->ky_hieu_ghe;
        $coTheHuyGiuCho = $ve->trang_thai === 'cho_thanh_toan'
            && ! $ve->da_soat_ve && $suatChieu
            && now()->diffInHours(app(\App\Services\SuatChieuKhaDungService::class)->thoiGianBatDau($suatChieu), false) >= 2;
        $lyDoKhongTheTra = app(\App\Services\HuyVeService::class)->lyDoKhongTheYeuCau($ve);
        $dangChoHuy = $ve->trang_thai === 'da_thanh_toan' && $ve->huy_cho_xac_nhan_den;
        $phieuHoan = $ve->phieuHoanTienNhom ?? $ve->phieuHoanTien;
    @endphp
    @php
        $tenPhim = $ve->bill_ten_phim ?: $suatChieu?->phim?->ten_phim ?: 'Thông tin phim đang cập nhật';
        $tenRap = $ve->bill_ten_rap ?: $chiNhanh?->ten_chi_nhanh ?: 'CineViet';
        $trangThai = [
            'da_thanh_toan' => ['Đã thanh toán', 'paid'],
            'cho_thanh_toan' => ['Chờ thanh toán', 'pending'],
            'da_huy' => ['Đã hủy', 'cancelled'],
        ][$ve->trang_thai] ?? ['Đã hủy', 'cancelled'];
    @endphp
    <svg class="ticket-icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <symbol id="ticket-film" viewBox="0 0 24 24"><path d="M4 9h16v11H4zM3 5l16-3 1 5L4 10zM7 4l3 4m3-5 3 4"/><path d="m10 12 5 3-5 3z"/></symbol>
        <symbol id="ticket-location" viewBox="0 0 24 24"><path d="m3 10 6 2 6-2 6 2v9l-6-2-6 2-6-2v-9Zm6 2v9m6-11v9"/><path d="M17 6c0 3-5 7-5 7S7 9 7 6a5 5 0 0 1 10 0Z"/><circle cx="12" cy="6" r="1.5"/></symbol>
        <symbol id="ticket-receipt" viewBox="0 0 24 24"><path d="M5 3h14v19l-3-2-4 2-4-2-3 2V3Z"/><path d="M8 7h8M8 11h8m-8 4h4m2 0h2"/></symbol>
        <symbol id="ticket-bell" viewBox="0 0 24 24"><path d="M5 16h14l-2-3V8a5 5 0 0 0-10 0v5l-2 3Zm-2 3h18m-12 2h6M12 1v2"/></symbol>
        <symbol id="ticket-print" viewBox="0 0 24 24"><path d="M7 8V3h10v5M7 17H3V8h18v9h-4M7 13h10v8H7zM17 10h1"/></symbol>
    </svg>

    <nav class="ticket-detail-toolbar" aria-label="Thao tác với vé">
        <a class="btn ticket-back" href="{{ route('datve.danhsachve') }}">← Quay lại danh sách vé</a>
        <div>
            <button class="btn ticket-print" type="button" onclick="window.print()"><svg class="ticket-icon" aria-hidden="true"><use href="#ticket-print"/></svg>In vé / PDF</button>
            <a class="btn btn-primary" href="{{ route('phim.danh_sach') }}">Đặt thêm vé</a>
        </div>
    </nav>

    <div class="ticket-detail-layout">
        <aside class="electronic-ticket" aria-labelledby="electronic-ticket-title">
            <span class="stub-notch notch-top-left" aria-hidden="true"></span><span class="stub-notch notch-top-right" aria-hidden="true"></span>
            <span class="stub-notch notch-bottom-left" aria-hidden="true"></span><span class="stub-notch notch-bottom-right" aria-hidden="true"></span>
            <p class="ticket-kicker">Vé điện tử</p>
            <span class="electronic-ticket-status is-{{ $trangThai[1] }}"><span aria-hidden="true">●</span>{{ $trangThai[0] }}</span>
            <h1 id="electronic-ticket-title">{{ $tenPhim }}</h1>
            <p class="electronic-ticket-code">Mã: <strong>{{ $maDatVe }}</strong></p>
            @if ($ve->trang_thai === 'da_thanh_toan')
                <div class="electronic-ticket-qr">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(192)->margin(4)->generate($maDatVe) !!}
                </div>
                <p class="electronic-ticket-hint">Đưa mã này cho nhân viên soát vé.</p>
                <p class="electronic-ticket-scan">{{ $ve->da_soat_ve ? 'Đã soát vé' : 'Chưa soát vé' }}</p>
            @else
                <div class="electronic-ticket-unissued">
                    <svg class="ticket-icon" aria-hidden="true"><use href="#ticket-receipt"/></svg>
                    <h2>Chưa phát mã QR vé</h2>
                    <p>{{ $ve->trang_thai === 'da_huy' ? 'Vé đã hủy không có giá trị vào rạp.' : 'Mã QR vé sẽ hiển thị sau khi thanh toán thành công.' }}</p>
                </div>
            @endif
        </aside>

        <div class="ticket-detail-information">
            <div class="ticket-information-grid">
                <section class="ticket-information-card" aria-labelledby="show-info-title">
                    <div class="ticket-section-icon"><svg class="ticket-icon" aria-hidden="true"><use href="#ticket-film"/></svg></div>
                    <h2 id="show-info-title">Thông tin suất chiếu</h2>
                    <p class="ticket-movie-name">{{ $tenPhim }}</p>
                    <div class="ticket-info-block"><h3>Rạp chiếu</h3><p>{{ $tenRap }}</p></div>
                    <p class="ticket-show-time">{{ $gioChieu ? \Carbon\Carbon::parse($gioChieu)->format('H:i') : 'Đang cập nhật' }} · {{ $ngayChieu ? \Carbon\Carbon::parse($ngayChieu)->format('d/m/Y') : 'Đang cập nhật' }}</p>
                    <p>Phòng: {{ $ve->bill_phong_chieu ?: $phongChieu?->ten_phong ?: 'Đang cập nhật' }}</p>
                    <p>Ghế: <strong>{{ $gheNgoi ?: 'Đang cập nhật' }}</strong></p>
                    <p class="ticket-format-label">{{ $ve->bill_loai_ve ?: (($suatChieu?->dinh_dang ?: '2D') . ' · 1 vé') }}</p>
                </section>

                <section class="ticket-information-card" aria-labelledby="customer-info-title">
                    <div class="ticket-section-icon"><svg class="ticket-icon" aria-hidden="true"><use href="#ticket-location"/></svg></div>
                    <h2 id="customer-info-title">Khách hàng & địa chỉ rạp</h2>
                    <div class="ticket-info-block"><h3>Khách hàng</h3>
                        <p>{{ $ve->bill_ten_khach ?: $ve->khach_ten ?: $ve->user?->name ?: 'Khách vãng lai' }}</p>
                        <p>{{ $ve->bill_email ?: $ve->khach_email ?: $ve->user?->email ?: 'Chưa có email' }}</p>
                        <p>{{ $ve->bill_sdt ?: $ve->khach_so_dien_thoai ?: $ve->user?->so_dien_thoai ?: 'Chưa có số điện thoại' }}</p>
                    </div>
                    <div class="ticket-info-block"><h3>Địa chỉ rạp</h3>
                        <p>{{ $ve->bill_dia_chi_rap ?: $chiNhanh?->dia_chi ?: 'Đang cập nhật' }}</p>
                        <p>Hotline: {{ $ve->bill_hotline_rap ?: $chiNhanh?->so_dien_thoai ?: '1900 0000' }}</p>
                    </div>
                </section>

                <section class="ticket-information-card ticket-payment-card" aria-labelledby="payment-info-title">
                    <div class="ticket-section-icon"><svg class="ticket-icon" aria-hidden="true"><use href="#ticket-receipt"/></svg></div>
                    <h2 id="payment-info-title">Chi tiết thanh toán</h2>
                    <dl class="ticket-payment-breakdown">
                        <div><dt>Vé xem phim</dt><dd>{{ number_format($tongVe, 0, ',', '.') }} VNĐ</dd></div>
                        @if ($tongCombo > 0)
                            <div><dt>Combo</dt><dd>{{ number_format($tongCombo, 0, ',', '.') }} VNĐ</dd></div>
                        @endif
                        <div><dt>Giảm giá</dt><dd>{{ $tienGiam > 0 ? '- ' : '' }}{{ number_format($tienGiam, 0, ',', '.') }} VNĐ</dd></div>
                        <div><dt>Hình thức</dt><dd>{{ $ve->bill_phuong_thuc ?: ($ve->nguon_dat === 'online' ? 'Online' : 'Tại quầy') }}</dd></div>
                        <div class="ticket-payment-total"><dt>{{ $ve->trang_thai === 'da_thanh_toan' ? 'Đã thanh toán' : 'Tổng thanh toán' }}</dt><dd>{{ number_format($tongTien, 0, ',', '.') }} VNĐ</dd></div>
                    </dl>
                    @if ($comboLines->isNotEmpty())
                        <ul class="ticket-combo-lines">@foreach ($comboLines as $veCombo)<li>{{ $veCombo->comboDichVu?->ten_combo ?: 'Combo' }} × {{ $veCombo->so_luong }}</li>@endforeach</ul>
                    @endif
                </section>
            </div>

            <section class="ticket-note-card" aria-labelledby="ticket-note-title">
                <div class="ticket-section-icon"><svg class="ticket-icon" aria-hidden="true"><use href="#ticket-bell"/></svg></div>
                <div class="ticket-note-content">
                    <h2 id="ticket-note-title">Ghi chú vé</h2>
                    @if ($dangChoHuy)
                        <div class="ticket-cancel-warning" data-ticket-cancel-status-url="{{ route('datve.trangthaihuy', $ve) }}">
                            <p><strong>Đang chờ hủy · <span data-ticket-cancel-seconds="{{ $ve->giayChoHuyConLai() }}">{{ gmdate('i:s', $ve->giayChoHuyConLai()) }}</span></strong></p>
                            <p>Vé sẽ tự động hủy sau 60 giây nếu bạn không chọn. Các ghế của vé vẫn được giữ trong lúc chờ.</p>
                            <p data-ticket-cancel-feedback role="status"></p>
                            <div class="ticket-note-actions">
                                <form method="POST" action="{{ route('datve.giuve', $ve) }}">@csrf<button class="btn" type="submit">Giữ vé</button></form>
                                <form method="POST" action="{{ route('datve.xacnhanhuy', $ve) }}">@csrf<button class="btn btn-danger" type="submit">Xác nhận hủy ngay</button></form>
                            </div>
                        </div>
                    @elseif ($lyDoKhongTheTra === null || $coTheHuyGiuCho)
                        <p>Bạn có thể hủy vé trước giờ chiếu ít nhất 2 tiếng khi vé chưa được soát.</p>
                    @elseif ($ve->trang_thai === 'da_huy')
                        <p>Vé đã hủy và không có giá trị vào rạp. {{ $ve->ly_do_huy }}</p>
                        @if ($phieuHoan)
                            <p><strong>Hoàn tiền · {{ $phieuHoan->tenTrangThai() }} · {{ number_format($phieuHoan->so_tien_hoan, 0, ',', '.') }} đ</strong></p>
                            @if ($phieuHoan->ghi_chu_xu_ly)<p>Lý do từ chối: {{ $phieuHoan->ghi_chu_xu_ly }}</p>@endif
                        @elseif ($ve->hoanTien)
                            <p><strong>Đã hoàn tại quầy · {{ number_format($ve->hoanTien->so_tien, 0, ',', '.') }} đ</strong></p>
                        @endif
                    @elseif ($ve->trang_thai === 'da_thanh_toan')
                        <p>{{ $lyDoKhongTheTra }}</p>
                    @else
                        <p>Vui lòng hoàn tất thanh toán trong thời gian giữ ghế.</p>
                    @endif
                    <p class="ticket-note-secondary">Ngày đặt: {{ $ve->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y · H:i') ?: 'Đang cập nhật' }}</p>
                    @if ($ngayGiaoDich)<p class="ticket-note-secondary">Ngày thanh toán: {{ $ngayGiaoDich }}</p>@endif
                    <div class="ticket-note-actions">
                        @if ($veConHieuLuc)
                            <a class="btn" href="{{ route('datve.chitietve', $veConHieuLuc) }}">Xem các ghế còn hiệu lực của vé này</a>
                        @endif
                        @if ($ve->trang_thai === 'cho_thanh_toan')<a class="btn btn-primary" href="{{ route('datve.thanhtoan', ['ids' => $idsThanhToan]) }}">Tiếp tục thanh toán đơn</a>@endif
                        @if ($lyDoKhongTheTra === null)
                            <button class="btn btn-danger" type="button" data-ticket-return-open aria-haspopup="dialog" aria-controls="ticket-return-dialog">Yêu cầu trả vé</button>
                            @include('dat_ve.partials.yeu_cau_tra_ve')
                        @elseif ($coTheHuyGiuCho)
                            <form method="POST" action="{{ route('datve.huyve', $ve) }}" onsubmit="return confirm('Bạn có chắc muốn hủy giữ chỗ?');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger" type="submit">Hủy giữ chỗ</button>
                            </form>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
