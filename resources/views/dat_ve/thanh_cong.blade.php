@extends('layouts.user')

@section('body_class', 'flow-page receipt-page')

@section('tieu_de', $veList->isNotEmpty() ? 'Đặt vé thành công' : 'Kết quả đặt vé')

@section('noi_dung')
    @if ($veList->isNotEmpty())
    @include('partials.booking-progress', ['step' => 3])
    <section class="panel booking-result">
        <div class="result-symbol" aria-hidden="true">✓</div>
        <h2>Đặt vé thành công!</h2>
        <div class="actions">
            @auth
                <a class="btn btn-primary" href="{{ url('/ve-cua-toi') }}">Xem vé của tôi</a>
            @endauth
            <a class="btn" href="{{ url('/phim') }}">Tiếp tục đặt vé</a>
        </div>
        @guest
            <p class="muted">Bạn là khách vãng lai. Vui lòng lưu mã vé/QR trên trang này; nhân viên có thể tra cứu bằng email hoặc số điện thoại bạn đã nhập khi thanh toán.</p>
        @endguest
    </section>
    @endif

    @if ($veList->isNotEmpty())
        @php
            $veDauTien = $veList->first();
            $suatChieu = $veDauTien->suatChieu;
            $phongChieu = $suatChieu?->phongChieu;
            $chiNhanh = $phongChieu?->chiNhanh;
            $maDatVe = $donThanhToan?->ma_don ?: $veDauTien->ma_ve;
            $tongTien = (int) ($donThanhToan?->tong_tien ?? $veList->sum('tong_tien'));
            $comboLines = $veList->flatMap(fn ($ve) => $ve->veCombos ?? collect());
            $tongCombo = (int) ($veDauTien->bill_tien_combo ?? $comboLines->sum(fn ($veCombo) => (int) $veCombo->don_gia * (int) $veCombo->so_luong));
            $tongGoc = (int) ($donThanhToan?->tong_tien_goc ?: $veList->sum('tong_tien'));
            $tongVe = (int) ($veDauTien->bill_tien_ve ?? max(0, $tongGoc - $tongCombo));
            $tienGiam = (int) ($donThanhToan?->tien_giam ?? $veDauTien->bill_tien_giam ?? 0);
            $ngayGiaoDichRaw = $veDauTien->bill_ngay_giao_dich ?: $donThanhToan?->thanh_toan_luc ?: $donThanhToan?->updated_at;
            $ngayGiaoDich = $ngayGiaoDichRaw ? \Carbon\Carbon::parse($ngayGiaoDichRaw)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y - H:i') : '';
            $ngayChieu = $veDauTien->bill_ngay_chieu ?: $veDauTien->suatChieu->ngay_chieu;
            $gioChieu = $veDauTien->bill_gio_chieu ?: $veDauTien->suatChieu->gio_bat_dau;
            $gheNgoi = $veDauTien->bill_ghe_ngoi ?: $veList->pluck('ghe.ky_hieu_ghe')->filter()->join(', ');
            $phuongThuc = $veDauTien->bill_phuong_thuc ?: ($donThanhToan ? strtoupper($donThanhToan->cong_thanh_toan) . ' / The ngan hang' : 'Tại quầy');
        @endphp

        <div class="panel">
            <style>
                .panel table { width: 100%; table-layout: fixed; border-collapse: collapse; }
                .panel table th { width: 200px; text-align: left; }
                .panel table th, .panel table td { padding: 8px 12px; vertical-align: top; }
            </style>

            <div style="text-align:center;padding-bottom:20px;border-bottom:1px solid #e5e7eb;margin-bottom:20px;">
                <span class="tag">Đã thanh toán</span>
                <h2 style="margin:10px 0 4px;">{{ $veDauTien->bill_ten_phim ?: $suatChieu?->phim?->ten_phim }}</h2>
                <p class="muted" style="margin:0 0 16px;">Mã vé: {{ $maDatVe }}</p>

                <div class="qr-box" style="display:inline-block;padding:12px;border:1px solid #e5e7eb;border-radius:8px;">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(160)->margin(1)->generate($maDatVe) !!}
                </div>
                <p class="muted" style="margin:8px 0 0;font-size:13px;">Đưa mã này cho nhân viên soát vé.</p>
            </div>

            <h3>Thông tin rạp</h3>
            <table>
                <tr><th>Rạp</th><td>{{ $veDauTien->bill_ten_rap ?: ($chiNhanh?->ten_chi_nhanh ?: 'CineViet') }}</td></tr>
                <tr><th>Địa chỉ</th><td>{{ $veDauTien->bill_dia_chi_rap ?: ($chiNhanh?->dia_chi ?: 'Đang cập nhật') }}</td></tr>
                <tr><th>Hotline</th><td>{{ $veDauTien->bill_hotline_rap ?: ($chiNhanh?->so_dien_thoai ?: '1900 0000') }}</td></tr>
            </table>

            <h3>Thông tin đặt vé</h3>
            <table>
                <tr><th>Mã đặt vé</th><td>#{{ $maDatVe }}</td></tr>
                <tr><th>Ngày giao dịch</th><td>{{ $ngayGiaoDich ?: '...' }}</td></tr>
                <tr><th>Khách hàng</th><td>{{ $veDauTien->bill_ten_khach ?: ($donThanhToan?->khach_ten ?: $veDauTien->khach_ten ?: 'Khách vãng lai') }}</td></tr>
                <tr><th>Email</th><td>{{ $veDauTien->bill_email ?: ($donThanhToan?->khach_email ?: $veDauTien->khach_email ?: '...') }}</td></tr>
                <tr><th>Số điện thoại</th><td>{{ $veDauTien->bill_sdt ?: ($donThanhToan?->khach_so_dien_thoai ?: $veDauTien->khach_so_dien_thoai ?: '...') }}</td></tr>
            </table>

            <h3>Thông tin suất chiếu</h3>
            <table>
                <tr><th>Tên phim</th><td>{{ $veDauTien->bill_ten_phim ?: $suatChieu?->phim?->ten_phim }}</td></tr>
                <tr><th>Ngày chiếu</th><td>{{ \Carbon\Carbon::parse($ngayChieu)->format('d/m/Y') }}</td></tr>
                <tr><th>Suất chiếu</th><td>{{ \Carbon\Carbon::parse($gioChieu)->format('H:i') }}</td></tr>
                <tr><th>Phòng chiếu</th><td>{{ $veDauTien->bill_phong_chieu ?: $phongChieu?->ten_phong }}</td></tr>
                <tr><th>Ghế ngồi</th><td>{{ $gheNgoi }}</td></tr>
                <tr><th>Loại vé</th><td>{{ $veDauTien->bill_loai_ve ?: (($suatChieu?->dinh_dang ?: '2D') . ' - ' . $veList->count() . ' vé') }}</td></tr>
            </table>

            <h3>Thông tin thanh toán</h3>
            <table>
                <tr><th>Vé xem phim ({{ $veList->count() }} ghế)</th><td>{{ number_format($tongVe, 0, ',', '.') }} VND</td></tr>
                @foreach ($comboLines as $veCombo)
                    <tr><th>{{ $veCombo->comboDichVu?->ten_combo }} x{{ $veCombo->so_luong }}</th><td>{{ number_format((int) $veCombo->don_gia * (int) $veCombo->so_luong, 0, ',', '.') }} VND</td></tr>
                @endforeach
                @if ($tienGiam > 0)
                    <tr><th>Giảm giá {{ $donThanhToan?->ma_giam_gia ? '(' . $donThanhToan->ma_giam_gia . ')' : '' }}</th><td>-{{ number_format($tienGiam, 0, ',', '.') }} VND</td></tr>
                @endif
                <tr><th>Tổng cộng</th><td><strong>{{ number_format($tongTien, 0, ',', '.') }} VND</strong></td></tr>
                <tr><th>Hình thức</th><td>{{ $phuongThuc }}</td></tr>
                <tr><th>Trạng thái</th><td>{{ $veDauTien->bill_trang_thai_thanh_toan ?: 'Đã thanh toán' }}</td></tr>
            </table>
        </div>
    @else
        <div class="panel booking-result">
            <div class="result-symbol result-neutral" aria-hidden="true">ⓘ</div>
            <h1>Chưa tìm thấy vé đã thanh toán</h1>
            <p class="muted">Kiểm tra lại vé của bạn hoặc chọn một suất chiếu mới.</p>
            <a class="btn btn-primary" href="{{ auth()->check() ? url('/ve-cua-toi') : url('/phim') }}">Quay lại</a>
        </div>
    @endif
@endsection
