@php
    $quanLy = auth('staff')->user();
    $soThongBao = $quanLy->unreadNotifications()->count();
    $soYeuCau = \App\Models\YeuCauCa::where('chi_nhanh_id', $quanLy->chi_nhanh_id)->where('trang_thai', 'cho_duyet')->count();
    $soSuCo = \App\Models\BaoTri::where('trang_thai', 'moi')
        ->whereHas('phongChieu', fn ($query) => $query->where('chi_nhanh_id', $quanLy->chi_nhanh_id))->count();
    $menuQuanLy = [
        ['label' => 'Tổng quan chi nhánh', 'route' => 'staff.quan_ly', 'match' => 'staff.quan_ly', 'icon' => 'grid'],
        ['label' => 'Suất chiếu', 'route' => 'staff.quanly.suatchieu.index', 'match' => 'staff.quanly.suatchieu.*', 'icon' => 'film'],
        ['label' => 'Đơn bao phòng', 'route' => 'staff.quanly.baophong.index', 'match' => 'staff.quanly.baophong.*', 'icon' => 'calendar'],
        ['label' => 'Nhân sự & ca làm', 'route' => 'staff.quanly.nhansu', 'match' => ['staff.quanly.nhansu', 'staff.quanly.nhanvien.*', 'staff.quanly.phanca.*', 'staff.quanly.yeucau.*', 'staff.quanly.nhatky', 'staff.quanly.lichsu'], 'icon' => 'users', 'count' => $soYeuCau],
        ['label' => 'Phòng & sự cố', 'route' => 'staff.quanly.baotri.danhsach', 'match' => 'staff.quanly.baotri.*', 'icon' => 'building', 'count' => $soSuCo],
        ['label' => 'Thống kê & báo cáo', 'route' => 'staff.quanly.thongke', 'match' => 'staff.quanly.thongke', 'icon' => 'chart'],
        ['label' => 'Chốt ca thu ngân', 'route' => 'staff.quanly.chotca.index', 'match' => 'staff.quanly.chotca.*', 'icon' => 'receipt'],
    ];
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    @include('staff.partials.entry-transition')
    <script src="{{ asset('js/admin-theme.js') }}?v={{ filemtime(public_path('js/admin-theme.js')) }}"></script>
    <title>@yield('tieu_de', 'Quản lý chi nhánh') · CineViet</title>
    <link data-admin-shell-asset rel="stylesheet" href="{{ asset('css/admin-base.css') }}?v={{ filemtime(public_path('css/admin-base.css')) }}">
    <link data-admin-shell-asset rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link data-admin-shell-asset rel="stylesheet" href="{{ asset('css/manager.css') }}?v={{ filemtime(public_path('css/manager.css')) }}">
    @stack('styles')
</head>
<body class="cinema-admin manager-shell">
    <a class="admin-skip-link" href="#manager-content">Đến nội dung chính</a>
    <div class="admin-shell">
        <aside class="sidebar" id="manager-sidebar" aria-label="Menu quản lý chi nhánh">
            <a class="brand" href="{{ route('staff.quan_ly') }}"><span class="brand-icon">@include('admin.partials.icon', ['name' => 'film'])</span><span>CINEVIET <b>PRO</b><small>HỆ THỐNG QUẢN LÝ RẠP</small></span></a>
            <div class="manager-branch-card">@include('admin.partials.icon', ['name' => 'building'])<div><small>Chi nhánh quản lý</small><strong>{{ $quanLy->chiNhanh?->ten_chi_nhanh ?: 'Chưa phân công chi nhánh' }}</strong></div></div>
            <nav class="admin-navigation" aria-label="Chức năng quản lý">
                <p class="nav-heading">Điều hành chi nhánh</p>
                @foreach ($menuQuanLy as $item)
                    <a class="nav-link {{ request()->routeIs(...(array) $item['match']) ? 'active' : '' }}" href="{{ route($item['route']) }}" @if (request()->routeIs(...(array) $item['match'])) aria-current="page" @endif>
                        @include('admin.partials.icon', ['name' => $item['icon']])<span>{{ $item['label'] }}</span>
                        @if (($item['count'] ?? 0) > 0)<span class="manager-nav-count">{{ $item['count'] }}</span>@endif
                    </a>
                @endforeach
                <p class="nav-heading">Trao đổi nội bộ</p>
                <a class="nav-link {{ request()->routeIs('staff.quanly.thongbao.*') ? 'active' : '' }}" href="{{ route('staff.quanly.thongbao.tao') }}">@include('admin.partials.icon', ['name' => 'mail'])<span>Gửi thông báo</span></a>
                <a class="nav-link {{ request()->routeIs('staff.thongbao.*') ? 'active' : '' }}" href="{{ route('staff.thongbao.index') }}">@include('admin.partials.icon', ['name' => 'bell'])<span>Thông báo của tôi</span>@if ($soThongBao > 0)<span class="manager-nav-count">{{ $soThongBao }}</span>@endif</a>
            </nav>
            <div class="sidebar-footer"><span class="session-dot"></span><div><strong>Quản lý chi nhánh</strong><small>Hệ thống vận hành nội bộ</small></div>@include('admin.partials.icon', ['name' => 'shield'])</div>
        </aside>
        <button class="sidebar-backdrop" id="manager-backdrop" type="button" aria-label="Đóng menu" hidden></button>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <button class="admin-menu-toggle" id="manager-menu-toggle" type="button" aria-label="Mở menu quản lý" aria-controls="manager-sidebar" aria-expanded="false">@include('admin.partials.icon', ['name' => 'menu'])</button>
                <div class="admin-heading">
                    @unless(request()->routeIs('staff.quan_ly'))<nav class="admin-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('staff.quan_ly') }}">Quản lý chi nhánh</a></nav>@endunless
                    <div class="admin-heading-title"><h1>@yield('tieu_de', 'Tổng quan chi nhánh')</h1></div>
                </div>
                <div class="admin-account">
                    <time class="mgr-page-date" datetime="{{ now()->toDateString() }}">{{ now()->format('d/m/Y') }}</time>
                    <button class="admin-theme-toggle" type="button" aria-label="Đổi giao diện sáng tối" title="Đổi giao diện sáng tối">@include('admin.partials.icon', ['name' => 'sun'])</button>
                    <a class="admin-site-link manager-notification" href="{{ route('staff.thongbao.index') }}" aria-label="Thông báo: {{ $soThongBao }} chưa đọc" title="Thông báo">@include('admin.partials.icon', ['name' => 'bell'])@if ($soThongBao > 0)<span>{{ $soThongBao }}</span>@endif</a>
                    <span class="admin-avatar" aria-hidden="true">{{ mb_substr($quanLy->ho_ten, 0, 1) }}</span>
                    <div class="admin-account-name"><strong>{{ $quanLy->ho_ten }}</strong><small>Quản lý chi nhánh</small></div>
                    <form method="POST" action="{{ route('staff.logout') }}">@csrf<button class="admin-logout" type="submit" aria-label="Đăng xuất" title="Đăng xuất">@include('admin.partials.icon', ['name' => 'logout'])</button></form>
                </div>
            </header>
            <div class="admin-navigation-progress" aria-hidden="true"></div>
            <p class="admin-navigation-status" role="status" aria-live="polite"></p>
            <div class="admin-navigation-error" role="alert" hidden></div>
            <main class="admin-main manager-content" id="manager-content" tabindex="-1" data-navigation-root="{{ route('staff.quan_ly') }}" data-notifications-root="{{ route('staff.thongbao.index') }}">
                @if (session('thongbao'))<div class="flash" role="status">{{ session('thongbao') }}</div>@endif
                @if ($errors->any())<div class="error-box" role="alert"><strong>Vui lòng kiểm tra lại thông tin.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                @yield('noi_dung')
            </main>
        </div>
    </div>
    @include('staff.partials.session')
    <template id="admin-page-scripts">@stack('scripts')</template>
    <script type="module" src="{{ asset('js/manager-layout.js') }}?v={{ filemtime(public_path('js/manager-layout.js')) }}"></script>
</body>
</html>
