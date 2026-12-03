    @foreach ($veIn as $ve)
        <article class="panel printed-ticket">
            <h2>Vé xem phim</h2>
            <p class="muted">Đã thanh toán</p>
            <div class="qr-box">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(180)->margin(1)->generate($ve->ma_ve) !!}</div>
            <p class="ticket-code">{{ $ve->ma_ve }}</p>
            <table>
                <tr><th>Phim</th><td>{{ $ve->bill_ten_phim ?: $ve->suatChieu?->phim?->ten_phim }}</td></tr>
                <tr><th>Rạp</th><td>{{ $ve->bill_ten_rap ?: $ve->suatChieu?->phongChieu?->chiNhanh?->ten_chi_nhanh }}</td></tr>
                <tr><th>Địa chỉ</th><td>{{ $ve->bill_dia_chi_rap ?: $ve->suatChieu?->phongChieu?->chiNhanh?->dia_chi }}</td></tr>
                <tr><th>Ngày chiếu</th><td>{{ $ve->bill_ngay_chieu?->format('d/m/Y') ?: ($ve->suatChieu ? \Carbon\Carbon::parse($ve->suatChieu->ngay_chieu)->format('d/m/Y') : '-') }}</td></tr>
                <tr><th>Giờ chiếu</th><td>{{ $ve->bill_gio_chieu ?: $ve->suatChieu?->gio_bat_dau }}</td></tr>
                <tr><th>Phòng</th><td>{{ $ve->bill_phong_chieu ?: $ve->suatChieu?->phongChieu?->ten_phong }}</td></tr>
                <tr><th>Ghế</th><td><strong>{{ $ve->ghe?->ky_hieu_ghe }}</strong></td></tr>
                <tr><th>Thành tiền</th><td>{{ number_format($ve->tong_tien, 0, ',', '.') }} VND</td></tr>
            </table>
        </article>
    @endforeach
