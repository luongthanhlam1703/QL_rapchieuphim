<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('staff.partials.entry-transition')
    <meta name="color-scheme" content="dark">
    <script src="{{ asset('js/admin-theme.js') }}?v={{ filemtime(public_path('js/admin-theme.js')) }}"></script>
    <title>@yield('title', 'Quản trị') · CineViet</title>
    <link data-admin-shell-asset rel="stylesheet" href="{{ asset('css/admin-base.css') }}?v={{ filemtime(public_path('css/admin-base.css')) }}">
    @stack('styles')
    <link data-admin-shell-asset rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="cinema-admin">
    <a class="admin-skip-link" href="#admin-content">Đến nội dung chính</a>
    <div class="admin-shell">
        <aside class="sidebar" id="admin-sidebar" aria-label="Menu quản trị">
            <a class="brand" href="{{ route('admin.phim.index') }}">
                <span class="brand-icon">@include('admin.partials.icon', ['name' => 'film'])</span>
                <span>CINEVIET <b>PRO</b><small>HỆ THỐNG QUẢN LÝ RẠP</small></span>
            </a>
            @php
                $phimLichChieuOpen = request()->routeIs('admin.phim.*', 'admin.tag.*', 'admin.suatchieu.*', 'admin.danhgia.*');
                $rapOpen = request()->routeIs('admin.chinhanh.*');
                $banHangOpen = request()->routeIs('admin.ve.*', 'admin.combo.*');
                $taiKhoanOpen = request()->routeIs('admin.taikhoan.*');
                $noiBoOpen = $taiKhoanOpen
                    && (
                        (request('vai_tro') && request('vai_tro') !== 'khach_hang')
                        || request('loai') === 'nhan_vien'
                    );
                $khachHangActive = request()->routeIs('admin.taikhoan.index')
                    && (
                        request('loai') === 'khach_hang'
                        || request('vai_tro') === 'khach_hang'
                    );
                $phucLoiOpen = request()->routeIs('admin.hang.*', 'admin.magiamgia.*');
                $vaiTroNoiBo = [
                    'chu' => 'Chủ',
                    'quan_ly' => 'Quản lý',
                    'thu_ngan' => 'Thu ngân',
                    'nhan_vien_ban_ve' => 'Nhân viên bán vé',
                    'nhan_vien_dich_vu' => 'Nhân viên dịch vụ',
                    'nhan_vien_soat_ve' => 'Nhân viên soát vé',
                    'ky_thuat_vien' => 'Kỹ thuật viên',
                ];
            @endphp
            <nav class="admin-navigation" aria-label="Chức năng quản trị">
                <p class="nav-heading">Tổng quan</p>
                <a class="nav-link {{ request()->routeIs('admin.thongke.*') ? 'active' : '' }}" href="{{ route('admin.thongke.index') }}">@include('admin.partials.icon', ['name' => 'grid']) Thống kê & Báo cáo</a>
                <a class="nav-link {{ request()->routeIs('admin.nhatky.*') ? 'active' : '' }}" href="{{ route('admin.nhatky.index') }}">@include('admin.partials.icon', ['name' => 'shield']) Nhật ký quản trị</a>
                <details class="nav-group" @if (request()->routeIs('admin.phim.*', 'admin.tag.*', 'admin.danhgia.*')) open @endif>
                    <summary class="nav-link">@include('admin.partials.icon', ['name' => 'film']) Quản lý nội dung</summary>
                    <div class="nav-children">
                        <a class="nav-link {{ request()->routeIs('admin.phim.*') ? 'active' : '' }}" href="{{ route('admin.phim.index') }}">Quản lý phim</a>
                        <a class="nav-link {{ request()->routeIs('admin.tag.*') ? 'active' : '' }}" href="{{ route('admin.tag.index') }}">Thể loại và thẻ</a>
                        <a class="nav-link {{ request()->routeIs('admin.danhgia.*') ? 'active' : '' }}" href="{{ route('admin.danhgia.index') }}">Quản lý đánh giá</a>
                    </div>
                </details>
                <p class="nav-heading">Vận hành rạp</p>
                <a class="nav-link {{ request()->routeIs('admin.suatchieu.*') ? 'active' : '' }}" href="{{ route('admin.suatchieu.index') }}">@include('admin.partials.icon', ['name' => 'calendar']) Quản lý suất chiếu</a>
                <details class="nav-group" @if ($rapOpen) open @endif>
                    <summary class="nav-link">@include('admin.partials.icon', ['name' => 'building']) Cụm rạp & Phòng chiếu</summary>
                    <div class="nav-children"><a class="nav-link {{ $rapOpen ? 'active' : '' }}" href="{{ route('admin.chinhanh.index') }}">Quản lý chi nhánh</a></div>
                </details>
                <details class="nav-group" @if ($banHangOpen) open @endif>
                    <summary class="nav-link">@include('admin.partials.icon', ['name' => 'ticket']) Bán hàng & Đặt vé</summary>
                    <div class="nav-children">
                        <a class="nav-link {{ request()->routeIs('admin.ve.*') ? 'active' : '' }}" href="{{ route('admin.ve.index') }}">Quản lý vé</a>
                        <a class="nav-link {{ request()->routeIs('admin.combo.*') ? 'active' : '' }}" href="{{ route('admin.combo.index') }}">Quản lý combo</a>
                    </div>
                </details>
                <p class="nav-heading">Hệ thống</p>
            <details class="nav-group" @if ($taiKhoanOpen) open @endif>
                <summary class="nav-link">@include('admin.partials.icon', ['name' => 'users']) Quản lý tài khoản</summary>
                <div class="nav-children">
                    <a class="nav-link {{ $khachHangActive ? 'active' : '' }}" href="{{ route('admin.taikhoan.index', ['loai' => 'khach_hang']) }}">Khách hàng</a>
                    <details class="nav-group nested" @if ($noiBoOpen) open @endif>
                        <summary class="nav-link">Nội bộ</summary>
                        <div class="nav-children">
                            @foreach ($vaiTroNoiBo as $vaiTro => $tenVaiTro)
                                <a class="nav-link {{ request()->routeIs('admin.taikhoan.index') && request('vai_tro') === $vaiTro ? 'active' : '' }}" href="{{ route('admin.taikhoan.index', ['vai_tro' => $vaiTro]) }}">{{ $tenVaiTro }}</a>
                            @endforeach
                        </div>
                    </details>
                </div>
            </details>

            <details class="nav-group" @if ($phucLoiOpen) open @endif>
                <summary class="nav-link">@include('admin.partials.icon', ['name' => 'gift']) Chương trình ưu đãi</summary>
                <div class="nav-children">
                    <a class="nav-link {{ request()->routeIs('admin.hang.*') ? 'active' : '' }}" href="{{ route('admin.hang.index') }}">Hạng khách hàng</a>
                    <a class="nav-link {{ request()->routeIs('admin.magiamgia.*') ? 'active' : '' }}" href="{{ route('admin.magiamgia.index') }}">Mã giảm giá</a>
                </div>
            </details>

            </nav>
            <div class="sidebar-footer"><span class="session-dot"></span><div><strong>CineViet Management</strong><small>Khu vực quản trị nội bộ</small></div>@include('admin.partials.icon', ['name' => 'shield'])</div>
        </aside>
        <button class="sidebar-backdrop" type="button" aria-label="Đóng menu" hidden></button>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <button class="admin-menu-toggle" type="button" aria-label="Mở menu quản trị" aria-controls="admin-sidebar" aria-expanded="false">@include('admin.partials.icon', ['name' => 'menu'])</button>
                <div class="admin-heading">
                    <nav class="admin-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('admin.thongke.index') }}">Quản trị hệ thống</a><span aria-hidden="true">›</span><span>@yield('page_title', 'Tổng quan')</span></nav>
                    <div class="admin-heading-title"><h1>@yield('page_title', 'Quản trị hệ thống')</h1>@yield('page_badge')</div>
                </div>
                @auth('staff')
                    <div class="admin-account">
                        <button class="admin-theme-toggle" type="button" aria-label="Chuyển sang giao diện sáng" title="Chuyển sang giao diện sáng" aria-pressed="false">
                            <svg class="admin-icon theme-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg>
                            <svg class="admin-icon theme-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 14A9 9 0 0 1 10 3.5 9 9 0 1 0 20.5 14Z"/></svg>
                        </button>
                        <a class="admin-site-link" href="{{ url('/') }}" title="Xem trang khách hàng" aria-label="Xem trang khách hàng">@include('admin.partials.icon', ['name' => 'external'])</a>
                        <span class="admin-avatar" aria-hidden="true">{{ mb_substr(auth('staff')->user()->ho_ten, 0, 1) }}</span>
                        <div class="admin-account-name"><strong>{{ auth('staff')->user()->ho_ten }}</strong><small>Quản trị viên hệ thống</small></div>
                        <form method="POST" action="{{ route('staff.logout') }}">@csrf<button class="admin-logout" type="submit" title="Đăng xuất" aria-label="Đăng xuất">@include('admin.partials.icon', ['name' => 'logout'])</button></form>
                    </div>
                @endauth
            </header>
            <div class="admin-navigation-progress" aria-hidden="true"></div>
            <p class="admin-navigation-status" role="status" aria-live="polite"></p>
            <div class="admin-navigation-error" role="alert" hidden></div>
            <main class="admin-main" id="admin-content" tabindex="-1">
                @if (session('thongbao'))<div class="flash" role="status">{{ session('thongbao') }}</div>@endif
                @if ($errors->any())<div class="error-box" role="alert">{{ $errors->first() }}</div>@endif
                @yield('content')
            </main>
        </div>
    </div>
    @include('staff.partials.session')
    <template id="admin-page-scripts">@stack('scripts')</template>
    <script type="module" src="{{ asset('js/admin-navigation.js') }}?v={{ filemtime(public_path('js/admin-navigation.js')) }}"></script>
</body>
</html>
