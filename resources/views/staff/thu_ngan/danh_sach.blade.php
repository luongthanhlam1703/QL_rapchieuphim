@extends('layouts.seller', ['isCashier' => true])

@section('tieu_de', 'Thu ngân')

@section('noi_dung')
    @php($soVeCanXemXetHoan = $thongKeHoanTien['so_ve'])
    <div class="workflow seller-workspace cashier-workspace" data-cashier-poll="{{ $tuKhoa === '' && $veList->currentPage() === 1 ? 'true' : 'false' }}">
    <section class="panel cashier-scan-panel" aria-labelledby="cashier-scan-title">
        <div class="cashier-scan-heading">
            <span class="cashier-scan-icon">@include('admin.partials.icon', ['name' => 'receipt'])</span>
            <div><h2 id="cashier-scan-title">Quét hoặc nhập mã đơn</h2><p class="muted">Dùng QR phiếu bán vé, mã vé đã in hoặc mã đơn bao phòng.</p></div>
        </div>
        <div class="actions seller-filter">
            <button class="btn-primary" id="start-qr-scan" type="button">Bật camera quét mã đơn</button>
            <button id="stop-qr-scan" type="button" disabled>Tắt camera</button>
        </div>
        <div class="qr-scanner" id="qr-scanner" data-lookup-url="{{ route('staff.thungan.index') }}" hidden>
            <video id="qr-camera-preview" autoplay muted playsinline aria-label="Camera quét mã QR"></video>
        </div>
        <p class="qr-scan-status" id="qr-scan-status" role="status" aria-live="polite"></p>
        <p class="cashier-scan-help">QR vé đã in cũng dùng để tra cứu hoàn tiền. Quét mã chỉ mở thông tin đơn. Hãy nhận tiền và kiểm tra thông tin trước khi xác nhận thanh toán.</p>
        <details class="cashier-manual-lookup"><summary>Nhập mã thủ công / dùng máy quét USB</summary>
        <form method="GET" action="{{ url('/staff/thu-ngan') }}" class="actions seller-filter">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input id="cashier-search" type="search" aria-label="Mã phiếu, mã vé hoặc mã bao phòng" name="q" value="{{ $tuKhoa }}" placeholder="Mã phiếu, mã vé hoặc mã bao phòng">
            <button class="btn-primary" type="submit">Tra cứu</button>
            <a href="{{ route('staff.thungan.index', ['tab' => $tab]) }}">Làm mới</a>
        </form>
        </details>
    </section>
    <div class="seller-stats cashier-queue-stats" aria-label="Tình hình xử lý">
        <div class="seller-stat"><span>Đơn tại quầy đã tạo</span><strong id="cashier-created-count">{{ $soDonDaTao }}</strong><small>Toàn bộ lịch sử chi nhánh, gồm cả đơn hủy</small></div>
        <div class="seller-stat"><span>Đơn đã thu tiền</span><strong id="cashier-collected-count">{{ $soDonDaThu }}</strong><small>Giữ lịch sử thu cả khi đã hoàn tiền</small></div>
        <div class="seller-stat">@include('admin.partials.icon', ['name' => 'receipt'])<span>Đơn chờ thu tiền</span><strong id="cashier-pending-count">{{ $soDonChoXuLy }}</strong><small>Đơn tại quầy cần xử lý</small></div>
        <div class="seller-stat">@include('admin.partials.icon', ['name' => 'ticket'])<span>Phiếu cần hoàn tiền</span><strong id="cashier-refund-count">{{ $soVeCanXemXetHoan }}</strong><small id="cashier-refund-amount">{{ number_format($thongKeHoanTien['so_tien'], 0, ',', '.') }} đ đang chờ hoàn</small></div>
    </div>
    <div class="panel seller-head">
        <nav class="work-tabs" aria-label="Trạng thái đơn hàng">
            <a href="{{ route('staff.thungan.index') }}" class="{{ $tab === 'cho_xu_ly' ? 'is-active' : '' }}" @if ($tab === 'cho_xu_ly') aria-current="page" @endif>Chờ thu tiền</a>
            <a href="{{ route('staff.thungan.index', ['tab' => 'hoan_tat']) }}" class="{{ $tab !== 'cho_xu_ly' ? 'is-active' : '' }}">Lịch sử đơn</a>
            <a href="{{ route('staff.thungan.hoantien.index') }}">Cần hoàn (<span id="cashier-refund-tab-count">{{ $soVeCanXemXetHoan }}</span>)</a>
        </nav>
        @if ($tab !== 'cho_xu_ly')
            <form method="GET" action="{{ route('staff.thungan.index') }}" class="actions seller-filter">
                <label>Trạng thái đơn
                    <select name="tab">
                        @foreach (['hoan_tat' => 'Đã thanh toán hoặc hủy', 'tat_ca' => 'Tất cả đơn', 'da_hoan' => 'Đã hoàn tại quầy'] as $key => $label)
                            <option value="{{ $key }}" @selected($tab === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit">Lọc lịch sử</button>
            </form>
        @endif
        <h2>{{ $tab === 'cho_xu_ly' ? 'Đơn chờ thu tiền tại quầy' : ($tab === 'da_hoan' ? 'Đơn có vé đã hoàn tại quầy' : ($tab === 'tat_ca' ? 'Tất cả đơn đã tạo' : 'Đơn đã thanh toán / hủy')) }}</h2>
        <div class="work-alert" id="cashier-refund-alert" role="status" @if ($soVeCanXemXetHoan === 0) hidden @endif>Có {{ $soVeCanXemXetHoan }} phiếu cần Thu ngân xử lý.</div>
        @if ($thongKeCaNhan)
            <details><summary>Thống kê của tôi</summary>
            <form method="GET" action="{{ route('staff.thungan.index') }}" class="actions seller-filter">
                <input type="hidden" name="tab" value="{{ $tab }}">
                @if ($tuKhoa !== '')
                    <input type="hidden" name="q" value="{{ $tuKhoa }}">
                @endif
                <label for="cashier-stat-date"><strong>Thống kê của tôi</strong></label>
                <input id="cashier-stat-date" type="date" name="ngay_thong_ke" value="{{ $ngayThongKe }}">
                <button type="submit">Xem</button>
            </form>
            <div class="seller-stats cashier-personal-stats">
                <div class="seller-stat cashier-personal-stat"><strong>{{ $thongKeCaNhan['so_don_da_xac_nhan'] }}</strong><span>Đơn đã xác nhận</span></div>
                <div class="seller-stat cashier-personal-stat"><strong>{{ $thongKeCaNhan['so_ve'] }}</strong><span>Vé đã thu</span></div>
                <div class="seller-stat cashier-personal-stat"><strong>{{ number_format($thongKeCaNhan['tien_da_thu'], 0, ',', '.') }} VND</strong><span>Tiền đã thu</span></div>
                <div class="seller-stat cashier-personal-stat"><strong>{{ number_format($thongKeCaNhan['tien_da_hoan'], 0, ',', '.') }} đ</strong><span>Tiền tôi đã hoàn trong ngày chọn</span></div>
                <div class="seller-stat cashier-personal-stat"><strong>{{ number_format($thongKeCaNhan['tien_thuan'], 0, ',', '.') }} đ</strong><span>Thực thu ròng của tôi</span></div>
            </div>
            </details>
        @endif

    </div>

    <section class="panel seller-table cashier-table" aria-label="Danh sách đơn hàng">
        <div class="seller-list-heading cashier-list-heading"><h2>Danh sách đơn hàng</h2><span>{{ $veList->total() }} kết quả · Tự cập nhật mỗi 10 giây khi không tìm kiếm, ở trang đầu</span></div>
        <table>
            <thead>
                <tr>
                    <th>Mã đơn hàng</th>
                    <th>Phim</th>
                    <th>Khách hàng</th>
                    <th>Thời gian đơn</th>
                    <th>Nguồn</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="cashier-orders">
                @forelse ($veList as $ve)
                    @php($order = $tongHopDon[$ve->id])
                    <tr>
                        <td><strong>{{ $ve->ma_dat_ve ?: $ve->ma_ve }}</strong></td>
                        <td>{{ $ve->suatChieu->phim->ten_phim }}</td>
                        <td><strong>{{ $ve->khach_ten ?: $ve->bill_ten_khach ?: $ve->user?->name ?: 'Khách tại quầy' }}</strong><br>{{ $ve->so_dien_thoai_khach ?: ($ve->khach_so_dien_thoai ?: '-') }}</td>
                        <td class="order-time">
                            <div>Tạo: {{ $ve->created_at?->format('d/m/Y H:i') ?: '-' }}</div>
                            @if ($ve->trang_thai === 'da_thanh_toan')
                                <div>Thanh toán: {{ $ve->bill_ngay_giao_dich?->format('d/m/Y H:i') ?: '-' }}</div>
                            @elseif ($ve->trang_thai === 'da_huy')
                                <div>Hủy: {{ $ve->huy_luc?->format('d/m/Y H:i') ?: '-' }}</div>
                            @endif
                        </td>
                        <td><span class="badge">{{ $ve->nguon_dat === 'online' ? 'Online' : 'Tại quầy' }}</span></td>
                        <td>
                            @if ($order['da_hoan'])
                                <span class="badge danger">{{ $order['da_hoan'] === $order['so_ve'] ? 'Đã hoàn toàn bộ' : 'Hoàn một phần' }}</span><br><small>{{ number_format($order['so_tien_hoan'], 0, ',', '.') }} đ</small>
                            @elseif ($ve->trang_thai === 'da_thanh_toan')
                                <span class="badge success">Đã thanh toán</span>
                            @elseif ($ve->trang_thai === 'cho_thanh_toan')
                                <span class="badge warning">Chờ thanh toán</span>
                            @elseif ($ve->nguon_dat === 'online' && $ve->bill_ngay_giao_dich)
                                <span class="badge danger">Đã hủy sau thanh toán</span>
                            @else
                                <span class="badge danger">Đã hủy</span>
                            @endif
                        </td>
                        <td><a class="btn-primary" href="{{ route('staff.thungan.chitiet', $ve) }}">Xem đơn</a>
                            @if ($ve->nguon_dat === 'truc_tiep' && $order['da_hoan'] < $order['so_ve'] && $ve->bill_ngay_giao_dich)
                                <a href="{{ route('staff.thungan.chitiet', $ve) }}">Hoàn vé</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="seller-empty">{{ $tab === 'cho_xu_ly' ? 'Không có đơn nào đang chờ xử lý.' : 'Chưa có đơn đã hoàn tất.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $veList->links('admin.partials.pagination') }}
    </section>
    </div>
@endsection
