@extends('layouts.staff')

@section('tieu_de', 'Chi tiết đơn thanh toán')

@section('noi_dung')
    <div class="workflow">
    <div class="panel">
        <span class="badge">{{ $ve->nguon_dat === 'online' ? 'Thanh toán online' : 'Thanh toán tại quầy' }}</span>
        <h2>Mã đơn hàng: {{ $maDon }}</h2>
        <p class="muted">
            {{ $ve->nguon_dat === 'online'
                ? 'Đơn online chỉ hiển thị kết quả do cổng thanh toán trả về, thu ngân không xác nhận thủ công.'
                : 'Kiểm tra thông tin, thu tiền của khách rồi xác nhận thanh toán toàn bộ đơn.' }}
        </p>
        @if ($canXemXetHoan)
            <div class="work-alert" role="alert">Đơn có vé online đã thanh toán rồi bị hủy. Cần đối chiếu yêu cầu hoàn tiền; hiện hệ thống chưa tự động hoàn tiền.</div>
        @endif
    </div>

    <div class="panel">
        <table>
            <tr><th>Phim</th><td>{{ $ve->suatChieu->phim->ten_phim }}</td></tr>
            <tr><th>Nguồn đặt</th><td>{{ $ve->nguon_dat === 'online' ? 'Online' : 'Tại quầy' }}</td></tr>
            <tr><th>Chi nhánh</th><td>{{ $ve->suatChieu->phongChieu->chiNhanh->ten_chi_nhanh }}</td></tr>
            <tr><th>Phòng</th><td>{{ $ve->suatChieu->phongChieu->ten_phong }}</td></tr>
            <tr><th>Ghế</th><td>{{ $veList->pluck('ghe.ky_hieu_ghe')->filter()->join(', ') }}</td></tr>
            <tr><th>Suất chiếu</th><td>{{ \Carbon\Carbon::parse($ve->suatChieu->ngay_chieu)->format('d/m/Y') }} {{ $ve->suatChieu->gio_bat_dau }}</td></tr>
            <tr><th>Số điện thoại</th><td>{{ $ve->so_dien_thoai_khach ?: ($ve->khach_so_dien_thoai ?: 'Không nhập') }}</td></tr>
            <tr><th>Tài khoản</th><td>{{ $ve->user ? ($ve->user->username ?? $ve->user->name) : 'Khách vãng lai' }}</td></tr>
            <tr><th>Tổng tiền</th><td><strong>{{ number_format($veList->sum('tong_tien'), 0, ',', '.') }} VND</strong></td></tr>
            <tr><th>Trạng thái</th><td>
                @if ($ve->trang_thai === 'da_huy' && $ve->nguon_dat === 'online' && $ve->bill_ngay_giao_dich)
                    Đã hủy sau thanh toán - cần xem xét hoàn tiền
                @elseif ($ve->trang_thai === 'da_huy')
                    Đã hủy
                @elseif ($ve->nguon_dat === 'online' && $thanhToanOnline)
                    {{ $thanhToanOnline->trang_thai === 'thanh_cong' ? 'Thanh toán thành công' : 'Thanh toán không thành công hoặc chưa hoàn tất' }}
                @elseif ($ve->trang_thai === 'da_thanh_toan')
                    Đã thanh toán
                @elseif ($ve->trang_thai === 'cho_thanh_toan')
                    Chờ thanh toán
                @else
                    Không thành công
                @endif
            </td></tr>
        </table>
    </div>

    <div class="panel">
        <h3>Sơ đồ ghế</h3>
        @include('staff.so_do_ghe', [
            'phongChieu' => $ve->suatChieu->phongChieu,
            'gheTrongDon' => $veList->pluck('ghe_id')->all(),
            'gheBiKhoa' => $gheDaDat,
        ])
    </div>

    <div class="panel work-table">
        <h3>Mã vé riêng trong đơn</h3>
        <table>
            <thead><tr><th>Ghế</th><th>Mã vé</th><th>Thành tiền</th><th>Trạng thái</th><th>Soát lúc</th><th>Hủy lúc / lý do</th></tr></thead>
            <tbody>
                @foreach ($veList as $item)
                    <tr>
                        <td>{{ $item->ghe?->ky_hieu_ghe }}</td>
                        <td>{{ $item->ma_ve }}</td>
                        <td>{{ number_format($item->tong_tien, 0, ',', '.') }} VND</td>
                        <td>
                            @if ($item->trang_thai === 'da_huy' && $item->nguon_dat === 'online' && $item->bill_ngay_giao_dich)
                                <span class="badge danger">Cần xem xét hoàn tiền</span>
                            @elseif ($item->trang_thai === 'da_huy')
                                <span class="badge danger">Đã hủy</span>
                            @elseif ($item->da_soat_ve)
                                <span class="badge success">Đã soát vé</span>
                            @elseif ($item->trang_thai === 'da_thanh_toan')
                                <span class="badge success">Đã thanh toán</span>
                            @else
                                <span class="badge warning">Chờ thanh toán</span>
                            @endif
                        </td>
                        <td>{{ $item->soat_luc?->format('d/m/Y H:i:s') ?: '-' }}</td>
                        <td>
                            {{ $item->huy_luc?->format('d/m/Y H:i') ?: '-' }}
                            @if ($item->huy_boi)<br><small>{{ $item->huy_boi }}</small>@endif
                            @if ($item->ly_do_huy)<br><small>{{ $item->ly_do_huy }}</small>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($veList->flatMap(fn ($item) => $item->veCombos)->isNotEmpty())
        <div class="panel">
            <h3>Combo dich vu</h3>
            <table>
                <thead><tr><th>Combo</th><th>So luong</th><th>Thanh tien</th></tr></thead>
                <tbody>
                    @foreach ($veList->flatMap(fn ($item) => $item->veCombos) as $veCombo)
                        <tr>
                            <td>{{ $veCombo->comboDichVu->ten_combo }}</td>
                            <td>{{ $veCombo->so_luong }}</td>
                            <td>{{ number_format($veCombo->don_gia * $veCombo->so_luong, 0, ',', '.') }} VND</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="actions">
        @if ($ve->nguon_dat === 'truc_tiep' && $ve->trang_thai === 'cho_thanh_toan')
            <form method="POST" action="{{ route('staff.thungan.xacnhan', $ve) }}">
                @csrf
                <button class="btn-primary" type="submit">Xác nhận thanh toán và in vé</button>
            </form>
            <form method="POST" action="{{ route('staff.thungan.huy', $ve) }}" onsubmit="return confirm('Huy ve cho thanh toan nay?')">
                @csrf
                <button class="btn-danger" type="submit">Hủy đơn</button>
            </form>
        @elseif ($ve->nguon_dat === 'truc_tiep' && $ve->trang_thai === 'da_thanh_toan')
            <a class="btn-primary" href="{{ route('staff.thungan.inve', $ve) }}">In lại vé</a>
        @endif
        <a href="{{ route('staff.thungan.index', ['tab' => $canXemXetHoan ? 'can_hoan_tien' : ($ve->trang_thai === 'cho_thanh_toan' ? 'cho_xu_ly' : 'hoan_tat')]) }}">Quay lại danh sách</a>
    </div>
    </div>
@endsection
