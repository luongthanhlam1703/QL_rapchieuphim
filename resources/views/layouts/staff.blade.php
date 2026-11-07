@php($embeddedSeller = request()->routeIs('staff.banve.chonghe', 'staff.banve.chitiet') && request()->boolean('modal'))
@if (auth('staff')->user()?->vai_tro === 'quan_ly')
    @include('layouts.manager')
@else
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('staff.partials.entry-transition')
    <title>@yield('tieu_de', 'Trang nhan vien')</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Segoe UI", Arial, sans-serif; background: #f4f6f8; color: #172033; min-height: 100vh; }
        .topbar { background: #111827; color: white; padding: 14px 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; box-shadow: 0 8px 24px rgba(15, 23, 42, .18); }
        .topbar h1 { margin: 0; font-size: 19px; }
        .staff-identity { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 12px; margin-top: 4px; color: #cbd5e1; font-size: 14px; }
        .staff-branch { color: #fcd34d; font-weight: 700; }
        .topbar form { margin: 0; }
        .topbar button { background: transparent; color: white; border: 1px solid rgba(255,255,255,.28); border-radius: 6px; padding: 8px 12px; cursor: pointer; }
        .page { max-width: 1240px; margin: 0 auto; padding: 24px 20px 40px; }
        .panel { background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 18px; margin-bottom: 16px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        .task { border: 1px solid #dbe3ef; border-radius: 8px; padding: 14px; background: #fbfdff; }
        .task h3 { margin: 0 0 8px; font-size: 16px; }
        .task p { margin: 0; color: #64748b; line-height: 1.45; }
        .badge { display: inline-flex; padding: 5px 9px; border-radius: 999px; background: #dbeafe; color: #1d4ed8; font-size: 13px; }
        .muted { color: #64748b; }
        table { border-collapse: collapse; width: 100%; background: white; margin-top: 10px; }
        th, td { border: 1px solid #e5e7eb; padding: 9px; text-align: left; }
        th { background: #f9fafb; }
        input, select { min-height: 34px; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: white; }
        .actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin: 12px 0; }
        .btn, .page a, .page button { display: inline-flex; align-items: center; justify-content: center; min-height: 34px; padding: 7px 11px; border-radius: 6px; border: 1px solid #d1d5db; background: white; color: #111827; text-decoration: none; cursor: pointer; font-size: 14px; }
        .btn-primary { background: #2563eb; border-color: #2563eb; color: white; }
        .btn-danger { color: #b91c1c; border-color: #fecaca; }
        .page a.btn-primary, .page button.btn-primary { background: #2563eb; border-color: #2563eb; color: white; font-weight: 700; }
        .page a.btn-primary:hover, .page button.btn-primary:hover { background: #1d4ed8; }
        .page button.btn-danger { background: #fff1f2; border-color: #fecaca; color: #b91c1c; font-weight: 700; }
        .notice { color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 10px 12px; border-radius: 6px; }
        .error { color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; padding: 10px 12px; border-radius: 6px; }
        .seat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(72px, 1fr)); gap: 8px; margin-top: 10px; }
        .seat { border: 1px solid #cbd5e1; border-radius: 7px; padding: 9px; background: #fff; display: flex; gap: 6px; align-items: center; }
        .seat.disabled { background: #f1f5f9; color: #94a3b8; }
        .workflow h2 { margin: 0 0 14px; font-size: 21px; }
        .workflow .work-tabs { display: flex; gap: 4px; border-bottom: 1px solid #e2e8f0; margin: -4px 0 18px; overflow-x: auto; }
        .workflow .work-tabs a { border: 0; border-radius: 0; background: transparent; color: #475569; font-weight: 700; padding: 10px 14px; white-space: nowrap; }
        .workflow .work-tabs a.is-active { border-bottom: 3px solid #2563eb; color: #1d4ed8; }
        .workflow .work-stats { display: flex; gap: 28px; flex-wrap: wrap; margin: 0 0 16px; padding: 0 2px 14px; border-bottom: 1px solid #e2e8f0; }
        .workflow .work-stat { display: grid; gap: 2px; }
        .workflow .work-stat strong { font-size: 22px; line-height: 1.2; }
        .workflow .work-stat span { color: #64748b; font-size: 13px; }
        .workflow .work-table { overflow-x: auto; }
        .workflow .work-table table { min-width: 840px; }
        .workflow .work-table th { font-size: 12px; color: #475569; white-space: nowrap; }
        .workflow .work-table td { vertical-align: middle; }
        .workflow .work-alert { border: 1px solid #fcd34d; background: #fffbeb; color: #92400e; padding: 12px 14px; border-radius: 6px; margin-bottom: 14px; }
        .workflow .work-empty { color: #64748b; padding: 14px 2px; }
        .workflow .badge.success { background: #dcfce7; color: #166534; }
        .workflow .badge.warning { background: #fef3c7; color: #92400e; }
        .workflow .badge.danger { background: #fee2e2; color: #991b1b; }
        @media (max-width: 760px) {
            .topbar { align-items: flex-start; flex-direction: column; }
            .page { padding: 16px; }
            table { display: block; overflow-x: auto; }
        }
    </style>
    @if ($embeddedSeller)
        <meta name="color-scheme" content="dark">
        <script src="{{ asset('js/admin-theme.js') }}?v={{ filemtime(public_path('js/admin-theme.js')) }}"></script>
        <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
        <link rel="stylesheet" href="{{ asset('css/seller-booking-modal.css') }}?v={{ filemtime(public_path('css/seller-booking-modal.css')) }}">
    @endif
    @stack('styles')
</head>
<body @if ($embeddedSeller) class="cinema-admin seller-booking-frame" @endif>
    @unless ($embeddedSeller)
    <header class="topbar">
        <div>
            <h1>@yield('tieu_de', 'Trang nhan vien')</h1>
            <div class="staff-identity">
                <span>{{ auth('staff')->user()->ho_ten }}</span>
                <span class="staff-branch">Chi nhánh: {{ auth('staff')->user()->chiNhanh?->ten_chi_nhanh ?: 'Chưa được phân công' }}</span>
            </div>
        </div>
        <div class="actions" style="margin:0">
            @if (auth('staff')->user()->vai_tro === 'thu_ngan')
                <a class="btn" style="background:transparent;color:white;border-color:rgba(255,255,255,.28)" href="{{ route('staff.thungan.index') }}">Đơn thu ngân</a>
            @elseif (auth('staff')->user()->vai_tro === 'nhan_vien_ban_ve')
                <a class="btn" style="background:transparent;color:white;border-color:rgba(255,255,255,.28)" href="{{ route('staff.banve.index') }}">Bán vé</a>
            @elseif (auth('staff')->user()->vai_tro === 'nhan_vien_soat_ve')
                <a class="btn" style="background:transparent;color:white;border-color:rgba(255,255,255,.28)" href="{{ route('staff.soat_ve') }}">Soát vé</a>
            @endif
            <a class="btn" style="background:transparent;color:white;border-color:rgba(255,255,255,.28)" href="{{ url('/staff/ca-cua-toi') }}">Ca của tôi</a>
            <a class="btn" style="background:transparent;color:white;border-color:rgba(255,255,255,.28)" href="{{ route('staff.thongbao.index') }}">Thông báo ({{ auth('staff')->user()->unreadNotifications()->count() }})</a>
            @if (auth('staff')->user()->vai_tro === 'quan_ly')
                <a class="btn" href="{{ route('staff.quanly.thongbao.tao') }}">Gửi thông báo</a>
            @endif
            <form method="POST" action="{{ route('staff.logout') }}">
                @csrf
                <button type="submit">Đăng xuất</button>
            </form>
        </div>
    </header>

    @endunless
    <main class="page">
        @if (session('thongbao'))
            <p class="notice">{{ session('thongbao') }}</p>
        @endif
        @if ($errors->any())
            <div class="error">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @include('staff.partials.shift-status')
        @yield('noi_dung')
    </main>
    @include('staff.partials.session')
</body>
</html>
@endif
