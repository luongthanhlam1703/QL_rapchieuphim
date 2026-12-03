@extends('layouts.seller', ['isCashier' => true])

@section('tieu_de', 'Chi tiết đơn thanh toán')

@section('noi_dung')
    @php
        $veIn = $veList->where('trang_thai', 'da_thanh_toan');
        $coTheIn = $ve->nguon_dat === 'truc_tiep' && $veIn->isNotEmpty();
        $phieuHoan = $ve->phieuHoanTienNhom ?? $ve->phieuHoanTien;
    @endphp
    <div class="workflow seller-workspace cashier-workspace cashier-detail">
    <div class="panel">
        <span class="badge">{{ $ve->nguon_dat === 'online' ? 'Thanh toán online' : 'Thanh toán tại quầy' }}</span>
        <h2>Mã đơn hàng: {{ $maDon }}</h2>
        <p class="muted">
            {{ $ve->nguon_dat === 'online'
                ? 'Đơn online chỉ hiển thị kết quả do cổng thanh toán trả về, thu ngân không xác nhận thủ công.'
                : 'Kiểm tra thông tin, thu tiền của khách rồi xác nhận thanh toán toàn bộ đơn.' }}
        </p>
        @if ($canXemXetHoan)
            <div class="work-alert" role="alert">Đơn có phiếu cần hoàn tiền. <a href="{{ route('staff.thungan.hoantien.index') }}">Mở hàng đợi hoàn tiền</a>.</div>
        @endif
    </div>

    @if ($coTheIn)
        <section class="panel cashier-ticket-section" aria-labelledby="cashier-ticket-title" id="ve-da-thanh-toan" data-auto-print="{{ session('in_ve_tu_dong') ? 'true' : 'false' }}">
            <div class="cashier-ticket-heading">
                <div><h2 id="cashier-ticket-title">Vé đã thanh toán</h2><p class="muted">Mỗi ghế có một mã QR để soát vé vào rạp.</p></div>
                <div class="actions"><button class="btn-primary" type="button" onclick="window.print()">In vé</button></div>
            </div>
            <div class="cashier-ticket-list">@include('staff.thu_ngan._ve_in', ['veIn' => $veIn])</div>
        </section>
    @endif

    <div class="panel cashier-order-summary">
        <h3>Thông tin đơn hàng</h3>
        <table>
            <tr><th>Phim</th><td>{{ $ve->suatChieu->phim->ten_phim }}</td></tr>
            <tr><th>Nguồn đặt</th><td>{{ $ve->nguon_dat === 'online' ? 'Online' : 'Tại quầy' }}</td></tr>
            <tr><th>Chi nhánh</th><td>{{ $ve->suatChieu->phongChieu->chiNhanh->ten_chi_nhanh }}</td></tr>
            <tr><th>Phòng</th><td>{{ $ve->suatChieu->phongChieu->ten_phong }}</td></tr>
            <tr><th>Ghế</th><td>{{ $veList->pluck('ghe.ky_hieu_ghe')->filter()->join(', ') }}</td></tr>
            <tr><th>Suất chiếu</th><td>{{ \Carbon\Carbon::parse($ve->suatChieu->ngay_chieu)->format('d/m/Y') }} {{ $ve->suatChieu->gio_bat_dau }}</td></tr>
            <tr><th>Tên khách nhận đồ</th><td>{{ $ve->khach_ten ?: $ve->bill_ten_khach ?: 'Khách tại quầy' }}</td></tr>
            <tr><th>Số điện thoại</th><td>{{ $ve->so_dien_thoai_khach ?: ($ve->khach_so_dien_thoai ?: 'Không nhập') }}</td></tr>
            <tr><th>Tài khoản</th><td>{{ $ve->user ? ($ve->user->username ?? $ve->user->name) : 'Khách vãng lai' }}</td></tr>
            <tr><th>Tổng tiền đơn ban đầu</th><td><strong>{{ number_format($veList->sum('tong_tien'), 0, ',', '.') }} VND</strong></td></tr>
            <tr><th>Đã hoàn tại quầy</th><td>{{ number_format($veList->sum(fn ($ticket) => $ticket->hoanTien?->so_tien ?? 0), 0, ',', '.') }} đ</td></tr>
            <tr><th>Trạng thái vé đang xem</th><td>
                @if ($ve->hoanTien)
                    Đã hoàn tiền tại quầy — QR không còn hiệu lực
                @elseif ($phieuHoan)
                    Đã hủy · Hoàn tiền: {{ $phieuHoan->tenTrangThai() }}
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

    <div class="panel cashier-detail-table">
        <h3>Mã vé riêng trong đơn</h3>
        <table>
            <thead><tr><th>Ghế</th><th>Mã vé</th><th>Thành tiền</th><th>Trạng thái</th><th>Soát lúc</th><th>Hủy lúc / lý do</th></tr></thead>
            <tbody>
                @foreach ($veList as $item)
                    @php($phieuCuaGhe = $item->phieuHoanTienNhom ?? $item->phieuHoanTien)
                    <tr>
                        <td>{{ $item->ghe?->ky_hieu_ghe }}</td>
                        <td>{{ $item->ma_ve }}</td>
                        <td>{{ number_format($item->tong_tien, 0, ',', '.') }} VND</td>
                        <td>
                            @if ($item->hoanTien)
                                <span class="badge danger">Đã hoàn {{ number_format($item->hoanTien->so_tien, 0, ',', '.') }} đ</span>
                            @elseif ($phieuCuaGhe)
                                <span class="badge">{{ $phieuCuaGhe->tenTrangThai() }}</span>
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
            <h3>Combo dịch vụ</h3>
            <table>
                <thead><tr><th>Combo</th><th>Số lượng</th><th>Thành tiền</th></tr></thead>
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

    @include('staff.thu_ngan._hoan_tien')

    <div class="actions">
        @if ($ve->nguon_dat === 'truc_tiep' && $ve->trang_thai === 'cho_thanh_toan')
            <form method="POST" action="{{ route('staff.thungan.xacnhan', $ve) }}">
                @csrf
                <button class="btn-primary" type="submit">Xác nhận thanh toán và in vé</button>
            </form>
            <form method="POST" action="{{ route('staff.thungan.huy', $ve) }}" onsubmit="return confirm('Hủy đơn chờ thanh toán này?')">
                @csrf
                <button class="btn-danger" type="submit">Hủy đơn</button>
            </form>
        @elseif ($coTheIn)
            <button class="btn-primary" type="button" onclick="window.print()">In lại vé</button>
        @endif
        <a href="{{ $canXemXetHoan ? route('staff.thungan.hoantien.index') : route('staff.thungan.index', ['tab' => $ve->trang_thai === 'cho_thanh_toan' ? 'cho_xu_ly' : 'hoan_tat']) }}">Quay lại danh sách</a>
    </div>
    </div>
@endsection
