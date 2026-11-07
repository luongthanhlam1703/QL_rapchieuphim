@extends('layouts.seller')

@section('tieu_de', 'Bán vé tại quầy')

@section('noi_dung')
    @php
        $homNay = now()->toDateString();
        $ngayMai = now()->addDay()->toDateString();
    @endphp

    <div id="seller-live-content">
        @if (session('thongbao'))<div class="flash" role="status">{{ session('thongbao') }}</div>@endif
        @if ($errors->any())<div class="error-box" role="alert">{{ $errors->first() }}</div>@endif
    <div class="workflow seller-workspace">
        <style>
            .seller-head { display: grid; gap: 14px; }
            .seller-summary { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; color: #475569; }
            .seller-summary strong { color: #0f172a; }
            .seller-filter { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
            .seller-filter input[type="search"] { min-width: min(100%, 280px); }
            .date-tabs, .status-tabs { display: flex; flex-wrap: wrap; gap: 8px; }
            .date-tabs a, .status-tabs a { padding: 7px 11px; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; background: #fff; }
            .date-tabs a.is-active, .status-tabs a.is-active { border-color: #2563eb; color: #1d4ed8; background: #eff6ff; font-weight: 700; }
            .movie-block { display: grid; grid-template-columns: 78px minmax(0, 1fr); gap: 14px; padding: 16px 0; border-bottom: 1px solid #e2e8f0; align-items: start; }
            .movie-block:last-child { border-bottom: 0; }
            .movie-poster { width: 78px; height: 112px; border-radius: 7px; overflow: hidden; background: #111827; color: #fff; display: grid; place-items: center; text-align: center; font-size: 11px; font-weight: 800; line-height: 1.3; }
            .movie-poster img { width: 100%; height: 100%; object-fit: cover; display: block; }
            .movie-content { min-width: 0; display: grid; gap: 12px; }
            .movie-title { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
            .movie-title h3 { margin: 0; }
            .showtime-buttons { display: flex; flex-wrap: wrap; gap: 10px; }
            .showtime-chip { display: inline-flex; align-items: center; gap: 6px; padding: 9px 12px; border: 1px solid #16a34a; border-radius: 6px; background: #f0fdf4; color: #166534; text-decoration: none; font-weight: 700; }
            .showtime-chip.low { border-color: #f59e0b; background: #fffbeb; color: #92400e; }
            .showtime-chip.critical { border-color: #ef4444; background: #fef2f2; color: #991b1b; }
            .showtime-chip.disabled { border-color: #cbd5e1; background: #f1f5f9; color: #64748b; cursor: not-allowed; }
            .seller-table { overflow-x: auto; }
            .seller-table table { min-width: 980px; }
            .order-time { white-space: nowrap; line-height: 1.5; }
            .order-code { font-weight: 800; }
            .money-note { display: block; color: #64748b; font-size: 12px; margin-top: 2px; }
            .inline-form { display: inline; }
            @media (max-width: 640px) {
                .movie-block { grid-template-columns: 56px minmax(0, 1fr); gap: 10px; }
                .movie-poster { width: 56px; height: 82px; font-size: 9px; }
            }
        </style>

        @if ($thongKeCaNhan)
            <div class="seller-stats" aria-label="Kết quả bán vé hôm nay của tôi">
                <div class="seller-stat">@include('admin.partials.icon', ['name' => 'receipt'])<span>Đơn hàng hôm nay</span><strong>{{ $thongKeCaNhan['so_don'] }}</strong><small>{{ $thongKeCaNhan['so_don_cho_thanh_toan'] }} đơn đang chờ thanh toán</small></div>
                <div class="seller-stat">@include('admin.partials.icon', ['name' => 'ticket'])<span>Vé của tôi hôm nay</span><strong>{{ $thongKeCaNhan['so_ve'] }}</strong><small>{{ $thongKeCaNhan['so_don_da_thanh_toan'] }} đơn đã thanh toán</small></div>
                <div class="seller-stat">@include('admin.partials.icon', ['name' => 'chart'])<span>Tổng tiền đơn hôm nay</span><strong>{{ number_format($thongKeCaNhan['tong_tien'], 0, ',', '.') }} <small>₫</small></strong><small>Đơn do tôi tạo tại quầy</small></div>
            </div>
        @endif
        <div class="panel seller-head">
            <nav class="work-tabs" aria-label="Chức năng bán vé">
                <a href="{{ route('staff.banve.index', ['ngay' => $ngayDangChon]) }}" class="{{ $tab === 'ban_ve' ? 'is-active' : '' }}" @if ($tab === 'ban_ve') aria-current="page" @endif>Bán vé</a>
                <a href="{{ route('staff.banve.index', ['tab' => 'da_tao', 'trang_thai' => 'cho_thanh_toan']) }}" class="{{ $tab === 'da_tao' ? 'is-active' : '' }}" @if ($tab === 'da_tao') aria-current="page" @endif>
                    Đơn đã tạo
                    @if ($soDonChoThu > 0)
                        <span class="badge warning">{{ $soDonChoThu }}</span>
                    @endif
                </a>
            </nav>

            <h2>{{ $tab === 'ban_ve' ? 'Chọn suất chiếu cho khách tại quầy' : 'Đơn đã tạo tại quầy' }}</h2>

            @if ($tab === 'ban_ve')
                <div class="date-tabs" aria-label="Lọc ngày chiếu">
                    <a href="{{ route('staff.banve.index', array_filter(['ngay' => $homNay, 'q' => $tuKhoa])) }}" class="{{ $ngayDangChon === $homNay ? 'is-active' : '' }}">Hôm nay</a>
                    <a href="{{ route('staff.banve.index', array_filter(['ngay' => $ngayMai, 'q' => $tuKhoa])) }}" class="{{ $ngayDangChon === $ngayMai ? 'is-active' : '' }}">Ngày mai</a>
                </div>
            @else
                <div class="status-tabs" aria-label="Lọc trạng thái đơn">
                    <a href="{{ route('staff.banve.index', array_filter(['tab' => 'da_tao', 'trang_thai' => 'cho_thanh_toan', 'q' => $tuKhoa])) }}" class="{{ $trangThaiDon === 'cho_thanh_toan' ? 'is-active' : '' }}">Chờ thu ngân <span class="badge warning">{{ $soDonChoThu }}</span></a>
                    <a href="{{ route('staff.banve.index', array_filter(['tab' => 'da_tao', 'trang_thai' => 'da_thanh_toan', 'q' => $tuKhoa])) }}" class="{{ $trangThaiDon === 'da_thanh_toan' ? 'is-active' : '' }}">Đã thanh toán</a>
                    <a href="{{ route('staff.banve.index', array_filter(['tab' => 'da_tao', 'trang_thai' => 'da_huy', 'q' => $tuKhoa])) }}" class="{{ $trangThaiDon === 'da_huy' ? 'is-active' : '' }}">Đã hủy</a>
                </div>
            @endif

            <form method="GET" action="{{ route('staff.banve.index') }}" class="seller-filter">
                <input type="hidden" name="tab" value="{{ $tab }}">
                @if ($tab === 'ban_ve')
                    <input type="date" name="ngay" value="{{ $ngayDangChon }}">
                @else
                    <input type="hidden" name="trang_thai" value="{{ $trangThaiDon }}">
                @endif
                <input type="search" name="q" value="{{ $tuKhoa }}" placeholder="{{ $tab === 'ban_ve' ? 'Tìm tên phim' : 'Mã đơn, mã vé, phim hoặc SĐT' }}" aria-label="Tìm kiếm">
                <button class="btn-primary" type="submit">Lọc</button>
                <a href="{{ route('staff.banve.index', $tab === 'da_tao' ? ['tab' => 'da_tao', 'trang_thai' => $trangThaiDon] : ['ngay' => $ngayDangChon]) }}">Làm mới</a>
            </form>
        </div>

        @if ($tab === 'ban_ve')
            <div class="panel">
                <div class="seller-list-heading"><h2>Suất chiếu · {{ \Carbon\Carbon::parse($ngayDangChon)->format('d/m/Y') }}</h2><span>{{ $suatTheoPhim->count() }} phim · {{ $suatChieus->count() }} suất chiếu</span></div>
                @forelse ($suatTheoPhim as $nhomSuat)
                    @php $phim = $nhomSuat->first()->phim; @endphp
                    <section class="movie-block">
                        <div class="movie-poster" aria-hidden="true">
                            @if ($phim?->poster)
                                <img src="{{ $phim->poster }}" alt="">
                            @else
                                {{ $phim?->ten_phim }}
                            @endif
                        </div>
                        <div class="movie-content">
                        <div class="movie-title">
                            <h3>{{ $phim?->ten_phim }}</h3>
                            <span class="muted">{{ $phim?->thoi_luong }} phút</span>
                        </div>
                        <div class="showtime-buttons">
                            @foreach ($nhomSuat as $suat)
                                @php
                                    $conTrong = (int) $suat->so_ghe_con_trong;
                                    $sucChua = max(1, (int) $suat->suc_chua_thuc_te);
                                    $tyLe = $conTrong / $sucChua;
                                    $class = $tyLe < 0.1 ? 'critical' : ($tyLe < 0.2 ? 'low' : '');
                                    $label = \Carbon\Carbon::parse($suat->gio_bat_dau)->format('H:i') . ' · ' . $suat->phongChieu->ten_phong . ' · ' . ($suat->dinh_dang ?: '2D');
                                @endphp
                                @if ($suat->ly_do_khoa_ban)
                                    <span class="showtime-chip disabled" aria-disabled="true" title="{{ $suat->ly_do_khoa_ban }} · {{ $suat->ngon_ngu_hien_thi }}"><strong class="showtime-hour">{{ \Carbon\Carbon::parse($suat->gio_bat_dau)->format('H:i') }}</strong><span class="showtime-remaining">Đã đóng bán</span><span class="showtime-room">{{ $suat->phongChieu->ten_phong }} · {{ $suat->dinh_dang ?: '2D' }}</span></span>
                                @elseif ($suat->da_het_ghe)
                                    <span class="showtime-chip disabled" aria-disabled="true" title="Hết ghế · {{ $suat->ngon_ngu_hien_thi }}"><strong class="showtime-hour">{{ \Carbon\Carbon::parse($suat->gio_bat_dau)->format('H:i') }}</strong><span class="showtime-remaining">Hết ghế</span><span class="showtime-room">{{ $suat->phongChieu->ten_phong }} · {{ $suat->dinh_dang ?: '2D' }}</span></span>
                                @else
                                    <a data-booking-modal class="showtime-chip {{ $class }}" href="{{ route('staff.banve.chonghe', $suat) }}" title="{{ $suat->ngon_ngu_hien_thi }}" aria-label="{{ $label }} · còn {{ $conTrong }} ghế" aria-haspopup="dialog"><strong class="showtime-hour">{{ \Carbon\Carbon::parse($suat->gio_bat_dau)->format('H:i') }}</strong><span class="showtime-remaining">Còn {{ $conTrong }} ghế</span><span class="showtime-room">{{ $suat->phongChieu->ten_phong }} · {{ $suat->dinh_dang ?: '2D' }} · {{ number_format($suat->gia_ve_goc, 0, ',', '.') }} ₫</span></a>
                                @endif
                            @endforeach
                        </div>
                        </div>
                    </section>
                @empty
                    <div class="seller-empty">@include('admin.partials.icon', ['name' => 'calendar'])Chưa có suất chiếu phù hợp trong ngày đã chọn.</div>
                @endforelse
                <div class="seller-legend"><span>Còn nhiều ghế</span><span>Còn dưới 20%</span><span>Còn dưới 10%</span></div>
            </div>
        @else
            <div class="panel seller-table work-table">
                <table>
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Giờ tạo</th>
                            <th>Phim + suất</th>
                            <th>Ghế</th>
                            <th>Khách</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($veDonHang as $don)
                            @php
                                $ve = $don['ve'];
                                $suat = $ve->suatChieu;
                                $khach = $ve->bill_ten_khach ?: $ve->khach_ten ?: null;
                                $sdt = $ve->bill_sdt ?: $ve->khach_so_dien_thoai ?: $ve->so_dien_thoai_khach;
                            @endphp
                            <tr>
                                <td>
                                    <span class="order-code">{{ $don['ma_don'] }}</span>
                                    @if ($don['cho_lau'])
                                        <span class="badge warning">Chờ lâu</span>
                                    @endif
                                </td>
                                <td class="order-time">{{ $ve->created_at?->format('d/m/Y H:i') ?: '-' }}</td>
                                <td>
                                    <strong>{{ $suat?->phim?->ten_phim ?: $ve->bill_ten_phim ?: '-' }}</strong><br>
                                    <span class="muted">
                                        {{ $ve->bill_ngay_chieu?->format('d/m/Y') ?: ($suat ? \Carbon\Carbon::parse($suat->ngay_chieu)->format('d/m/Y') : '-') }}
                                        {{ $ve->bill_gio_chieu ? \Carbon\Carbon::parse($ve->bill_gio_chieu)->format('H:i') : ($suat?->gio_bat_dau ? \Carbon\Carbon::parse($suat->gio_bat_dau)->format('H:i') : '') }}
                                        · {{ $ve->bill_phong_chieu ?: $suat?->phongChieu?->ten_phong }}
                                    </span>
                                </td>
                                <td>{{ $don['ghe'] ?: '-' }}</td>
                                <td>{{ $khach ?: 'Khách tại quầy' }}@if($sdt)<br><span class="muted">{{ $sdt }}</span>@endif</td>
                                <td>
                                    {{ number_format($don['tong_tien'], 0, ',', '.') }} VND
                                    @if ($don['tien_giam'] > 0)
                                        <span class="money-note">đã giảm {{ number_format($don['tien_giam'], 0, ',', '.') }} VND</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($ve->trang_thai === 'da_thanh_toan')
                                        <span class="badge success">Đã thanh toán</span>
                                    @elseif ($ve->trang_thai === 'da_huy')
                                        <span class="badge danger">Đã hủy</span>
                                    @else
                                        <span class="badge warning">Chờ thu ngân</span>
                                    @endif
                                </td>
                                <td>
                                    <a class="btn-primary" data-booking-receipt href="{{ route('staff.banve.chitiet', $ve) }}">Xem mã</a>
                                    @if ($ve->trang_thai === 'cho_thanh_toan' && (int) $ve->ban_boi_id === (int) auth('staff')->id())
                                        <form class="inline-form" method="POST" action="{{ route('staff.banve.huy', $ve) }}" onsubmit="return confirm('Hủy đơn này và trả ghế về sơ đồ?')">
                                            @csrf
                                            <button type="submit">Hủy đơn</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8">Chưa có đơn phù hợp.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    </div>
    <dialog class="seller-booking-modal" id="seller-booking-modal" aria-labelledby="seller-booking-title">
        <header class="seller-booking-header"><div><small>BÁN VÉ TẠI QUẦY</small><h2 id="seller-booking-title">Chọn ghế & tạo đơn</h2></div><div class="seller-booking-tools"><button class="admin-theme-toggle" type="button" aria-label="Đổi giao diện sáng tối" title="Đổi giao diện sáng tối">@include('admin.partials.icon', ['name' => 'sun'])</button><button type="button" data-close-booking aria-label="Đóng bảng chọn ghế">@include('admin.partials.icon', ['name' => 'plus'])</button></div></header>
        <div class="seller-booking-body">
            <p class="seller-booking-loading" role="status">Đang tải sơ đồ ghế…</p>
            <iframe id="seller-booking-frame" title="Sơ đồ ghế và thông tin tạo đơn" hidden></iframe>
        </div>
    </dialog>
    <link rel="stylesheet" href="{{ asset('css/seller-booking-modal.css') }}?v={{ filemtime(public_path('css/seller-booking-modal.css')) }}">
    <script src="{{ asset('js/seller-booking-modal.js') }}?v={{ filemtime(public_path('js/seller-booking-modal.js')) }}"></script>
@endsection
