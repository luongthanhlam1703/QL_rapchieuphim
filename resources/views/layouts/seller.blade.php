<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    @include('staff.partials.entry-transition')
    <script src="{{ asset('js/admin-theme.js') }}?v={{ filemtime(public_path('js/admin-theme.js')) }}"></script>
    <title>@yield('tieu_de', 'Bán vé tại quầy') · CineViet</title>
    <link rel="stylesheet" href="{{ asset('css/admin-base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/seller.css') }}?v={{ filemtime(public_path('css/seller.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/staff-shifts.css') }}?v={{ filemtime(public_path('css/staff-shifts.css')) }}">
</head>
<body class="cinema-admin seller-shell">
    <a class="admin-skip-link" href="#seller-content">Đến nội dung chính</a>
    <div class="admin-shell">
        <aside class="sidebar" id="seller-sidebar" aria-label="Menu bán vé">
            <a class="brand" href="{{ route('staff.banve.index') }}"><span class="brand-icon">@include('admin.partials.icon', ['name' => 'film'])</span><span>CINEVIET <b>PRO</b><small>HỆ THỐNG QUẢN LÝ RẠP</small></span></a>
            <nav class="admin-navigation">
                <p class="nav-heading">Quầy bán vé</p>
                <a class="nav-link {{ request('tab') !== 'da_tao' ? 'active' : '' }}" href="{{ route('staff.banve.index') }}">@include('admin.partials.icon', ['name' => 'ticket']) Bán vé tại quầy</a>
                <a class="nav-link {{ request('tab') === 'da_tao' ? 'active' : '' }}" href="{{ route('staff.banve.index', ['tab' => 'da_tao']) }}">@include('admin.partials.icon', ['name' => 'receipt']) Đơn đã tạo</a>
                <p class="nav-heading">Công việc của tôi</p>
                <a class="nav-link" data-seller-shifts href="{{ route('staff.ca_cua_toi') }}" aria-haspopup="dialog" aria-controls="seller-shifts">@include('admin.partials.icon', ['name' => 'calendar']) Ca làm việc</a>
                <a class="nav-link" data-seller-notifications href="{{ route('staff.thongbao.index') }}" aria-haspopup="dialog" aria-controls="seller-notifications">Thông báo (<span data-notification-count>{{ auth('staff')->user()->unreadNotifications()->count() }}</span>)</a>
            </nav>
            <div class="sidebar-footer"><span class="session-dot"></span><div><strong>Nhân viên bán vé</strong><small>Khu vực nội bộ</small></div>@include('admin.partials.icon', ['name' => 'shield'])</div>
        </aside>
        <button id="seller-menu-backdrop" class="seller-menu-backdrop" type="button" aria-label="Đóng menu bán vé" hidden></button>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <button class="admin-menu-toggle" id="seller-menu-toggle" type="button" aria-label="Mở menu bán vé" aria-controls="seller-sidebar" aria-expanded="false">@include('admin.partials.icon', ['name' => 'menu'])</button>
                <div class="admin-heading">
                    <div class="admin-breadcrumb"><span>Nội bộ</span><span aria-hidden="true">›</span><span>Quầy bán vé</span></div>
                    <div class="admin-heading-title"><h1>@yield('tieu_de', 'Bán vé tại quầy')</h1></div>
                </div>
                <div class="admin-account">
                    <button class="admin-theme-toggle" type="button" aria-label="Đổi giao diện sáng tối" title="Đổi giao diện sáng tối">@include('admin.partials.icon', ['name' => 'sun'])</button>
                    <span class="admin-avatar" aria-hidden="true">{{ mb_substr(auth('staff')->user()->ho_ten, 0, 1) }}</span>
                    <div class="admin-account-name"><strong>{{ auth('staff')->user()->ho_ten }}</strong><small>Nhân viên bán vé</small></div>
                    <form method="POST" action="{{ route('staff.logout') }}">@csrf<button class="admin-logout" type="submit" title="Đăng xuất" aria-label="Đăng xuất">@include('admin.partials.icon', ['name' => 'logout'])</button></form>
                </div>
            </header>
            <main class="admin-main" id="seller-content">
                <div class="seller-branch-line">@include('admin.partials.icon', ['name' => 'building'])<span>{{ auth('staff')->user()->chiNhanh?->ten_chi_nhanh ?: 'Chưa phân công chi nhánh' }}</span><span class="seller-live">{{ auth('staff')->user()->dangTrongCa() ? 'Đang trong ca' : 'Ngoài giờ ca' }}</span></div>
                <p id="seller-navigation-status" role="status" aria-live="polite" hidden></p>
                <div id="seller-shift-status">@include('staff.partials.shift-status')</div>
                @yield('noi_dung')
            </main>
        </div>
    </div>
    <dialog id="seller-notifications" class="seller-notifications" aria-labelledby="seller-notifications-title" data-token="{{ csrf_token() }}">
        <header class="seller-notifications-heading">
            <h2 id="seller-notifications-title">Thông báo của tôi</h2>
            <button type="button" data-close-notifications aria-label="Đóng thông báo">Đóng ×</button>
        </header>
        <p class="muted">Thông báo nội bộ và cập nhật ca làm việc.</p>
        <p data-notification-status role="status" aria-live="polite" hidden></p>
        <div data-notification-list></div>
    </dialog>
    <dialog id="seller-shifts" class="seller-notifications seller-shifts" aria-labelledby="seller-shifts-title" data-token="{{ csrf_token() }}" data-url="{{ route('staff.ca_cua_toi') }}">
        <header class="seller-notifications-heading">
            <h2 id="seller-shifts-title">Ca làm & yêu cầu của tôi</h2>
            <button type="button" data-close-shifts aria-label="Đóng lịch ca">Đóng ×</button>
        </header>
        <p data-shift-message role="status" aria-live="polite" hidden></p>
        <div data-shift-content></div>
    </dialog>
    @include('staff.partials.session')
    <script src="{{ asset('js/seller-shifts.js') }}?v={{ filemtime(public_path('js/seller-shifts.js')) }}"></script>
    <script src="{{ asset('js/seller-notifications.js') }}?v={{ filemtime(public_path('js/seller-notifications.js')) }}"></script>
    <script src="{{ asset('js/seller-navigation.js') }}?v={{ filemtime(public_path('js/seller-navigation.js')) }}"></script>
    <script>
        document.getElementById('seller-menu-toggle').addEventListener('click', function () {
            const open = this.getAttribute('aria-expanded') !== 'true';
            this.setAttribute('aria-expanded', String(open));
            document.body.classList.toggle('seller-menu-open', open);
            document.getElementById('seller-menu-backdrop').hidden = !open;
        });
        document.getElementById('seller-menu-backdrop').addEventListener('click', () => {
            document.body.classList.remove('seller-menu-open');
            document.getElementById('seller-menu-toggle').setAttribute('aria-expanded', 'false');
            document.getElementById('seller-menu-backdrop').hidden = true;
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                document.body.classList.remove('seller-menu-open');
                document.getElementById('seller-menu-toggle').setAttribute('aria-expanded', 'false');
                document.getElementById('seller-menu-backdrop').hidden = true;
            }
        });
    </script>
</body>
</html>
