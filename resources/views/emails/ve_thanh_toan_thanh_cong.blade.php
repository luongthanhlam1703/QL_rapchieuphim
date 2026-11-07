<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Bien lai CineViet</title>
</head>
<body style="margin:0; padding:24px; background:#f4f6f8; font-family:'Courier New', Courier, monospace; color:#111827;">
@php
    $veDauTien = $veList->first();
    $suatChieu = $veDauTien?->suatChieu;
    $phongChieu = $suatChieu?->phongChieu;
    $chiNhanh = $phongChieu?->chiNhanh;
    $gheNgoi = $veDauTien?->bill_ghe_ngoi ?: $veList->pluck('ghe.ky_hieu_ghe')->filter()->join(', ');
    $comboLines = $veList->flatMap(fn ($ve) => $ve->veCombos ?? collect());
    $tongCombo = (int) $comboLines->sum(fn ($veCombo) => (int) $veCombo->don_gia * (int) $veCombo->so_luong);
    $tongGoc = (int) ($donThanhToan->tong_tien_goc ?: $veList->sum('tong_tien'));
    $tongVe = max(0, $tongGoc - $tongCombo);
    $tienGiam = (int) ($donThanhToan->tien_giam ?? 0);
    $thoiGianGiaoDich = $donThanhToan->thanh_toan_luc ?: $donThanhToan->updated_at;
    $ngayGiaoDich = $thoiGianGiaoDich ? $thoiGianGiaoDich->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y - H:i') : '';
    $ngayChieuRaw = $veDauTien?->bill_ngay_chieu ?: $suatChieu?->ngay_chieu;
    $gioChieuRaw = $veDauTien?->bill_gio_chieu ?: $suatChieu?->gio_bat_dau;
    $ngayChieu = $ngayChieuRaw ? \Carbon\Carbon::parse($ngayChieuRaw)->format('d/m/Y') : '';
    $gioChieu = $gioChieuRaw ? \Carbon\Carbon::parse($gioChieuRaw)->format('H:i') : '';
    $qrSrc = $qrPng
        ? (isset($message)
            ? $message->embedData($qrPng, 'don-' . $donThanhToan->ma_don . '.png', 'image/png')
            : 'data:image/png;base64,' . base64_encode($qrPng))
        : null;
@endphp
    <div style="max-width:720px; margin:0 auto; background:#ffffff; border:1px solid #d1d5db; border-radius:8px; overflow:hidden;">
        <div style="padding:24px 28px; text-align:center; border-bottom:2px dashed #9ca3af;">
            <div style="font-size:24px; font-weight:700; letter-spacing:.5px;">CINEVIET</div>
            <div style="margin-top:8px;">Rap: {{ $veDauTien?->bill_ten_rap ?: ($chiNhanh?->ten_chi_nhanh ?: 'CineViet') }}</div>
            <div>Địa chỉ: {{ $veDauTien?->bill_dia_chi_rap ?: ($chiNhanh?->dia_chi ?: 'Dang cap nhat') }}</div>
            <div>Hotline: {{ $veDauTien?->bill_hotline_rap ?: ($chiNhanh?->so_dien_thoai ?: '1900 0000') }}</div>
        </div>

        <div style="padding:24px 28px;">
            <div style="text-align:center; font-size:22px; font-weight:700; margin-bottom:18px;">
                HOA DON / VE XEM PHIM
            </div>

            <div style="border-top:1px dashed #9ca3af; border-bottom:1px dashed #9ca3af; padding:14px 0; margin-bottom:18px;">
                <div><strong>Ma ve (Booking ID):</strong> #{{ $donThanhToan->ma_don }}</div>
                <div><strong>Ngay giao dich:</strong> {{ $ngayGiaoDich }}</div>
                <div><strong>Khach hang:</strong> {{ $veDauTien?->bill_ten_khach ?: ($donThanhToan->khach_ten ?: 'Khach vang lai') }}</div>
                <div><strong>Email:</strong> {{ $veDauTien?->bill_email ?: ($donThanhToan->khach_email ?: '...') }}</div>
                <div><strong>SĐT:</strong> {{ $veDauTien?->bill_sdt ?: ($donThanhToan->khach_so_dien_thoai ?: '...') }}</div>            </div>

            <div style="margin-bottom:18px;">
                <div><strong>Ten phim:</strong> {{ $veDauTien?->bill_ten_phim ?: $suatChieu?->phim?->ten_phim }}</div>
                <div><strong>Ngay chieu:</strong> {{ $ngayChieu }}</div>
                <div><strong>Suat chieu:</strong> {{ $gioChieu }}</div>                <div><strong>Phong chieu:</strong> {{ $veDauTien?->bill_phong_chieu ?: $phongChieu?->ten_phong }}</div>
                <div><strong>Ghe ngoi:</strong> {{ $gheNgoi }}</div>
                <div><strong>Loai ve:</strong> {{ $veDauTien?->bill_loai_ve ?: (($suatChieu?->dinh_dang ?: '2D') . ' - 1 ve') }}</div>
            </div>

            <div style="border-top:1px dashed #9ca3af; padding-top:16px;">
                <div style="font-weight:700; margin-bottom:10px;">THONG TIN THANH TOAN:</div>

                <table style="width:100%; border-collapse:collapse; font-family:'Courier New', Courier, monospace;">
                    <tr>
                        <td style="padding:6px 0;">- Ve xem phim ({{ $veList->count() }} ghe)</td>
                        <td style="padding:6px 0; text-align:right;">{{ number_format($tongVe, 0, ',', '.') }} VND</td>
                    </tr>

                    @foreach ($comboLines as $veCombo)
                        <tr>
                            <td style="padding:6px 0;">- {{ $veCombo->comboDichVu?->ten_combo }} (x{{ $veCombo->so_luong }})</td>
                            <td style="padding:6px 0; text-align:right;">{{ number_format((int) $veCombo->don_gia * (int) $veCombo->so_luong, 0, ',', '.') }} VND</td>
                        </tr>
                    @endforeach

                    @if ($tienGiam > 0)
                        <tr>
                            <td style="padding:6px 0;">- Giam gia {{ $donThanhToan->ma_giam_gia ? '(' . $donThanhToan->ma_giam_gia . ')' : '' }}</td>
                            <td style="padding:6px 0; text-align:right;">-{{ number_format($tienGiam, 0, ',', '.') }} VND</td>
                        </tr>
                    @endif

                    <tr>
                        <td style="padding:12px 0 6px; border-top:1px dashed #9ca3af; font-weight:700;">Tong cong</td>
                        <td style="padding:12px 0 6px; border-top:1px dashed #9ca3af; text-align:right; font-weight:700;">{{ number_format((int) $donThanhToan->tong_tien, 0, ',', '.') }} VND</td>
                    </tr>
                </table>

                <div style="margin-top:12px;"><strong>Hinh thuc:</strong> {{ strtoupper($donThanhToan->cong_thanh_toan) }} / The ngan hang</div>
                <div><strong>Trang thai:</strong> Da thanh toan</div>
            </div>

            <div style="margin-top:22px; padding:18px; text-align:center; border:2px dashed #111827; border-radius:8px;">
                <div style="font-weight:700; margin-bottom:12px;">MA QR CHECK-IN / SOAT VE</div>

                <div style="display:inline-block; margin:8px 10px; padding:12px; border:1px solid #d1d5db; border-radius:8px; background:#ffffff;">
                    @if ($qrSrc)
                        <img src="{{ $qrSrc }}" width="220" height="220" alt="QR {{ $donThanhToan->ma_don }}" style="display:block; width:220px; height:220px; margin:0 auto;">
                    @endif
                    <div style="margin-top:8px; font-size:13px;">Ma ve</div>
                    <div style="font-weight:700; letter-spacing:1px;">{{ $donThanhToan->ma_don }}</div>
                </div>

                <div style="margin-top:10px; font-size:13px;">Nhan vien quet QR de tra cuu toan bo ve trong don va soat ve.</div>
            </div>

            <div style="margin-top:22px; text-align:center; border-top:1px dashed #9ca3af; padding-top:16px;">
                Cam on quy khach va chuc quy khach xem phim vui ve!
            </div>
        </div>
    </div>
</body>
</html>
