@extends('layouts.seller', ['isService' => true])

@section('tieu_de', 'Nhân viên dịch vụ')

@section('noi_dung')
    <div class="seller-workspace service-workspace" data-service-poll="true">
    @php($newComboNotifications = auth('staff')->user()->unreadNotifications()->where('data->loai', 'combo_can_chuan_bi')->count())
    <div id="service-new-orders" class="cashier-notice" role="status" @if (!$newComboNotifications) hidden @endif>Có {{ $newComboNotifications }} thông báo đơn combo mới. Mở Thông báo để xem món và tên khách cần chuẩn bị.</div>
    <div class="panel service-panel">
        <h2>Combo cần chuẩn bị và giao</h2>
        <div class="actions">
            <button id="start-qr-scan" type="button">Quét QR vé</button>
            <button id="stop-qr-scan" type="button" disabled>Tắt camera</button>
        </div>
        <div class="qr-scanner" id="qr-scanner" data-lookup-url="{{ route('staff.dichvu.tracuu') }}" data-lookup-param="ma_ve" data-code-label="mã vé hoặc mã đơn" hidden>
            <video id="qr-camera-preview" autoplay muted playsinline aria-label="Camera tra cứu combo"></video>
        </div>
        <p id="qr-scan-status" role="status" aria-live="polite"></p>
        <form method="GET" action="{{ route('staff.dichvu.tracuu') }}" class="actions seller-filter">
            <input type="search" name="ma_ve" aria-label="Mã vé, mã đơn, email hoặc số điện thoại" placeholder="Mã vé, mã đơn, email hoặc số điện thoại" required>
            <button class="btn-primary" type="submit">Mở combo của đơn</button>
        </form>

        @if ($thongKeCaNhan)
            <details><summary>Thống kê của tôi</summary>
            <form method="GET" action="{{ route('staff.dich_vu') }}" class="actions seller-filter">
                @if ($tuKhoa)
                    <input type="hidden" name="q" value="{{ $tuKhoa }}">
                @endif
                <input type="hidden" name="trang_thai" value="{{ $trangThai }}">
                <label for="service-stat-date"><strong>Thống kê của tôi</strong></label>
                <input id="service-stat-date" type="date" name="ngay_thong_ke" value="{{ $ngayThongKe }}">
                <button type="submit">Xem</button>
            </form>
            <div class="seller-stats" id="service-personal-stats">
                <div class="seller-stat service-stat"><strong>{{ $thongKeCaNhan['so_phan'] }}</strong><span>Phần đã giao</span></div>
                <div class="seller-stat service-stat"><strong>{{ $thongKeCaNhan['so_dong_combo'] }}</strong><span>Dòng combo</span></div>
                <div class="seller-stat service-stat"><strong>{{ number_format($thongKeCaNhan['gia_tri'], 0, ',', '.') }} VND</strong><span>Giá trị đã giao</span></div>
            </div>
            </details>
        @endif

        <form method="GET" action="{{ url('/staff/dich-vu') }}" class="actions seller-filter">
            <input type="hidden" name="ngay_thong_ke" value="{{ $ngayThongKe }}">
            <input type="search" aria-label="Tìm combo" name="q" value="{{ $tuKhoa }}" placeholder="Mã vé, phim, combo, email hoặc SĐT">
            <select name="trang_thai" aria-label="Trạng thái giao combo">
                <option value="chua_giao" {{ $trangThai === 'chua_giao' ? 'selected' : '' }}>Chưa giao</option>
                @foreach (\App\Models\VeCombo::TRANG_THAI_CHUAN_BI as $ma => $ten)
                    <option value="{{ $ma }}" @selected($trangThai === $ma)>{{ $ten }}</option>
                @endforeach
                <option value="da_giao" {{ $trangThai === 'da_giao' ? 'selected' : '' }}>Đã giao</option>
                <option value="tat_ca" {{ $trangThai === 'tat_ca' ? 'selected' : '' }}>Tất cả</option>
            </select>
            <button class="btn-primary" type="submit">Lọc</button>
            <a href="{{ url('/staff/dich-vu') }}">Làm mới</a>
        </form>
    </div>

    <div class="panel service-panel" id="service-queue">
        <div class="seller-list-heading"><h2>Danh sách combo</h2><span>{{ $veCombos->total() }} dòng phù hợp</span></div>
        <table>
            <thead>
                <tr>
                    <th>Mã vé</th>
                    <th>Phim / Ghế</th>
                    <th>Combo</th>
                    <th>Số lượng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($veCombos as $veCombo)
                    <tr>
                        <td><strong>{{ $veCombo->ve->ma_dat_ve ?: $veCombo->ve->ma_ve }}</strong><br><small class="muted">Vé {{ $veCombo->ve->ma_ve }}</small></td>
                        <td>
                            {{ $veCombo->ve->suatChieu->phim->ten_phim }}<br>
                            {{ $veCombo->ve->suatChieu->phongChieu->ten_phong }} - {{ $veCombo->ve->ghe->ky_hieu_ghe }}
                        </td>
                        <td>{{ $veCombo->comboDichVu->ten_combo }}</td>
                        <td>{{ $veCombo->so_luong }}</td>
                        <td>
                            @if ($veCombo->da_giao)
                                <span class="badge success">Đã giao</span>
                                @if ($veCombo->thoi_gian_giao)
                                    <br>{{ \Carbon\Carbon::parse($veCombo->thoi_gian_giao)->format('d/m/Y H:i') }}
                                @endif
                            @else
                                <span class="badge warning">{{ \App\Models\VeCombo::TRANG_THAI_CHUAN_BI[$veCombo->trang_thai_chuan_bi] ?? 'Chưa giao' }}</span>
                            @endif
                        </td>
                        <td>
                            @if (! $veCombo->da_giao)
                                <form method="POST" action="{{ route('staff.dichvu.giao', $veCombo) }}" onsubmit="return confirm('Xác nhận đã giao đủ combo này cho khách?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn-primary" type="submit">Xác nhận giao</button>
                                </form>
                                <form method="POST" action="{{ route('staff.dichvu.chuanbi', $veCombo) }}" class="actions">
                                    @csrf
                                    @method('PATCH')
                                    <select name="trang_thai" required aria-label="Trạng thái chuẩn bị {{ $veCombo->comboDichVu->ten_combo }}">
                                        <option value="">Đổi trạng thái</option>
                                        @foreach (\App\Models\VeCombo::TRANG_THAI_CHUAN_BI as $ma => $ten)
                                            <option value="{{ $ma }}" @selected($veCombo->trang_thai_chuan_bi === $ma)>{{ $ten }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit">Lưu</button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="seller-empty">Không có combo phù hợp với bộ lọc.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $veCombos->links('admin.partials.pagination') }}
    </div>
    </div>
@endsection
