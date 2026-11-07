@extends('layouts.staff')

@section('tieu_de', 'Thu ngan')

@section('noi_dung')
    <div class="workflow">
    <style>
        .qr-scanner { max-width: 480px; margin-top: 12px; }
        .qr-scanner[hidden] { display: none; }
        .qr-scanner video { display: block; width: 100%; aspect-ratio: 4 / 3; object-fit: cover; background: #111827; border-radius: 6px; }
        .qr-scan-status { min-height: 20px; margin: 8px 0 0; color: #475569; }
        .qr-scan-error { color: #b91c1c; }
        .cashier-table { overflow-x: auto; }
        .cashier-table table { min-width: 920px; }
        .order-time { white-space: nowrap; line-height: 1.5; }
    </style>
    <div class="panel">
        <nav class="work-tabs" aria-label="Trạng thái đơn hàng">
            <a href="{{ route('staff.thungan.index', array_filter(['tab' => 'cho_xu_ly', 'q' => $tuKhoa])) }}" class="{{ $tab === 'cho_xu_ly' ? 'is-active' : '' }}" @if ($tab === 'cho_xu_ly') aria-current="page" @endif>Chờ xử lý</a>
            <a href="{{ route('staff.thungan.index', array_filter(['tab' => 'hoan_tat', 'q' => $tuKhoa])) }}" class="{{ $tab === 'hoan_tat' ? 'is-active' : '' }}" @if ($tab === 'hoan_tat') aria-current="page" @endif>Đã hoàn tất</a>
            <a href="{{ route('staff.thungan.index', ['tab' => 'can_hoan_tien']) }}" class="{{ $tab === 'can_hoan_tien' ? 'is-active' : '' }}" @if ($tab === 'can_hoan_tien') aria-current="page" @endif>Cần xem xét hoàn tiền (<span id="cashier-refund-tab-count">{{ $soVeCanXemXetHoan }}</span>)</a>
        </nav>
        <div class="work-stats">
            <div class="work-stat"><strong id="cashier-pending-count">{{ $soDonChoXuLy }}</strong><span>Đơn tại quầy chờ thu tiền</span></div>
            <div class="work-stat"><strong id="cashier-refund-count">{{ $soVeCanXemXetHoan }}</strong><span>Vé online đã trả tiền rồi hủy</span></div>
        </div>
        <h2>{{ $tab === 'cho_xu_ly' ? 'Đơn chờ thu tiền tại quầy' : ($tab === 'can_hoan_tien' ? 'Vé cần xem xét hoàn tiền' : 'Đơn đã hoàn tất') }}</h2>
        <div class="work-alert" id="cashier-refund-alert" role="status" @if ($soVeCanXemXetHoan === 0) hidden @endif>Có {{ $soVeCanXemXetHoan }} vé online đã thanh toán rồi bị hủy. Thu ngân cần đối chiếu; hệ thống chưa tự động hoàn tiền.</div>
        @if ($thongKeCaNhan)
            <form method="GET" action="{{ route('staff.thungan.index') }}" class="actions">
                <input type="hidden" name="tab" value="{{ $tab }}">
                @if ($tuKhoa !== '')
                    <input type="hidden" name="q" value="{{ $tuKhoa }}">
                @endif
                <label for="cashier-stat-date"><strong>Ca của tôi hôm nay</strong></label>
                <input id="cashier-stat-date" type="date" name="ngay_thong_ke" value="{{ $ngayThongKe }}">
                <button type="submit">Xem</button>
            </form>
            <div class="work-stats">
                <div class="work-stat"><strong>{{ $thongKeCaNhan['so_don_da_xac_nhan'] }}</strong><span>Đơn đã xác nhận</span></div>
                <div class="work-stat"><strong>{{ $thongKeCaNhan['so_ve'] }}</strong><span>Vé đã thu</span></div>
                <div class="work-stat"><strong>{{ number_format($thongKeCaNhan['tien_da_thu'], 0, ',', '.') }} VND</strong><span>Tiền đã thu</span></div>
            </div>
        @endif
        <form method="GET" action="{{ url('/staff/thu-ngan') }}" class="actions">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input id="cashier-search" type="text" name="q" value="{{ $tuKhoa }}" placeholder="Quét hoặc nhập mã đơn hàng" autofocus>
            <button class="btn-primary" type="submit">Tra cứu</button>
            <a href="{{ route('staff.thungan.index', ['tab' => $tab]) }}">Làm mới</a>
        </form>
        <div class="actions">
            <button class="btn-primary" id="start-qr-scan" type="button">Bật quét QR</button>
            <button id="stop-qr-scan" type="button" disabled>Tắt quét QR</button>
        </div>
        <div class="qr-scanner" id="qr-scanner" data-lookup-url="{{ route('staff.thungan.index') }}" hidden>
            <video id="qr-camera-preview" autoplay muted playsinline aria-label="Camera quét mã QR"></video>
        </div>
        <p class="qr-scan-status" id="qr-scan-status" role="status" aria-live="polite"></p>
    </div>

    <div class="panel cashier-table work-table">
        <table>
            <thead>
                <tr>
                    <th>{{ $tab === 'can_hoan_tien' ? 'Mã vé / đơn' : 'Mã đơn hàng' }}</th>
                    <th>Phim</th>
                    <th>Khách hàng</th>
                    <th>Chi nhánh</th>
                    <th>Thời gian đơn</th>
                    <th>Nguồn</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="cashier-orders">
                @forelse ($veList as $ve)
                    <tr>
                        <td><strong>{{ $tab === 'can_hoan_tien' ? $ve->ma_ve : ($ve->ma_dat_ve ?: $ve->ma_ve) }}</strong>@if ($tab === 'can_hoan_tien')<br><small class="muted">Đơn {{ $ve->ma_dat_ve ?: '-' }}</small>@endif</td>
                        <td>{{ $ve->suatChieu->phim->ten_phim }}</td>
                        <td>{{ $ve->so_dien_thoai_khach ?: ($ve->khach_so_dien_thoai ?: '-') }}</td>
                        <td>{{ $ve->suatChieu->phongChieu->chiNhanh->ten_chi_nhanh }}</td>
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
                            @if ($ve->trang_thai === 'da_thanh_toan')
                                <span class="badge success">Đã thanh toán</span>
                            @elseif ($ve->trang_thai === 'cho_thanh_toan')
                                <span class="badge warning">Chờ thanh toán</span>
                            @elseif ($ve->nguon_dat === 'online' && $ve->bill_ngay_giao_dich)
                                <span class="badge danger">Đã hủy sau thanh toán</span>
                            @else
                                <span class="badge danger">Đã hủy</span>
                            @endif
                        </td>
                        <td><a class="btn-primary" href="{{ route('staff.thungan.chitiet', $ve) }}">Xem đơn</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8">{{ $tab === 'cho_xu_ly' ? 'Không có đơn nào đang chờ xử lý.' : ($tab === 'can_hoan_tien' ? 'Không có vé online đã thanh toán rồi hủy.' : 'Chưa có đơn đã hoàn tất.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $veList->links() }}
    </div>
    @if ($tuKhoa === '' && $veList->currentPage() === 1)
        <script>
            (() => {
                const search = document.getElementById('cashier-search');
                const tbody = document.getElementById('cashier-orders');
                setInterval(async () => {
                    if (document.hidden || search.value.trim() !== '') return;
                    try {
                        const response = await fetch('{{ route('staff.thungan.index', ['tab' => $tab]) }}', {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Staff-Background': '1' },
                            cache: 'no-store',
                        });
                        if (!response.ok) return;
                        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                        const freshRows = page.getElementById('cashier-orders');
                        if (freshRows) tbody.replaceChildren(...freshRows.children);
                        for (const id of ['cashier-pending-count', 'cashier-refund-count', 'cashier-refund-tab-count', 'cashier-refund-alert']) {
                            const current = document.getElementById(id);
                            const fresh = page.getElementById(id);
                            if (current && fresh) current.replaceWith(fresh);
                        }
                    } catch (error) {
                        // Keep the visible list when the network is temporarily unavailable.
                    }
                }, 10000);
            })();
        </script>
    @endif
    @vite('resources/js/cashier-qr.js')
    </div>
@endsection
