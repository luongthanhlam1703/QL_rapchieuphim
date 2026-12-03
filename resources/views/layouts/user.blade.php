<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('tieu_de', 'CineViet')</title>
    <style>
        * { box-sizing: border-box; }
        :root {
            --brand-red: #df1d17;
            --ink: #071735;
            --muted: #627493;
            --line: #dfe8f6;
            --soft: #f6f9fd;
            --panel: #ffffff;
        }
        body { margin: 0; font-family: Arial, sans-serif; background: var(--soft); color: var(--ink); }
        .topbar { position: sticky; top: 0; z-index: 20; background: #fff; border-bottom: 1px solid #edf2fa; box-shadow: 0 8px 24px rgba(20, 43, 84, .04); }
        .topbar-inner { max-width: 1580px; min-height: 82px; margin: 0 auto; padding: 0 28px; display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 26px; }
        .brand { color: var(--brand-red); text-decoration: none; font-size: 34px; line-height: 1; font-weight: 900; letter-spacing: 0; text-transform: uppercase; }
        .nav-links { display: flex; align-items: center; gap: 18px; flex-wrap: nowrap; }
        .primary-nav { justify-content: flex-start; }
        .nav-actions { justify-content: flex-end; gap: 16px; }
        .nav-links a, .nav-links button { display: inline-flex; align-items: center; min-height: 38px; padding: 0 1px; border: 0; color: #526995; background: transparent; text-decoration: none; cursor: pointer; font-size: 16px; font-weight: 600; white-space: nowrap; position: relative; }
        .nav-links a::before, .nav-links button::before { content: ""; position: absolute; left: 2px; right: 2px; bottom: 0; height: 2px; border-radius: 2px; background: transparent; }
        .nav-links a:hover, .nav-links button:hover, .nav-links .active { color: var(--brand-red); }
        .nav-links a:hover::before, .nav-links button:hover::before, .nav-links .active::before { background: var(--brand-red); }
        .nav-caret::after { content: "⌄"; margin-left: 7px; font-size: 16px; color: currentColor; transform: translateY(-1px); }
        .menu-item { position: relative; display: inline-flex; align-items: center; }
        .menu-dropdown { position: absolute; top: calc(100% + 8px); left: -14px; min-width: 236px; padding: 8px 0; border: 1px solid #dfe8f6; border-radius: 7px; background: #fff; box-shadow: 0 18px 36px rgba(65, 89, 132, .14); opacity: 0; visibility: hidden; transform: translateY(8px); transition: .16s ease; }
        .menu-item:hover .menu-dropdown, .menu-item:focus-within .menu-dropdown { opacity: 1; visibility: visible; transform: translateY(0); }
        .menu-dropdown a { display: flex; min-height: 41px; align-items: center; padding: 0 30px; color: #5f7197; font-size: 17px; font-weight: 500; }
        .menu-dropdown a::before { display: none; }
        .menu-dropdown a:hover { color: var(--brand-red); background: #f7fbff; }
        .search-pill { width: 330px; min-height: 50px; padding: 0 18px; border: 1px solid #d7e3f5; border-radius: 25px; display: flex; align-items: center; gap: 12px; color: #8ea0c4; background: #fff; flex: 0 0 auto; }
        .search-pill input { width: 100%; min-height: auto; padding: 0; border: 0; outline: 0; color: #687b9f; font-size: 16px; }
        .search-pill input::placeholder { color: #b3c0db; }
        .icon-link { gap: 7px; }
        .location-link { width: 38px; justify-content: center; font-size: 21px !important; }
        .notification-menu { position: relative; display: inline-flex; align-items: center; }
        .notification-button { width: 42px; min-height: 42px !important; justify-content: center; border-radius: 50%; font-size: 21px !important; color: #526995 !important; }
        .notification-button::before { display: none; }
        .notification-badge { position: absolute; top: 3px; right: 2px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px; background: var(--brand-red); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 900; box-shadow: 0 0 0 2px #fff; }
        .notification-panel { position: absolute; top: calc(100% + 10px); right: -54px; width: min(360px, calc(100vw - 28px)); padding: 8px; border: 1px solid #dfe8f6; border-radius: 8px; background: #fff; box-shadow: 0 18px 36px rgba(65, 89, 132, .16); opacity: 0; visibility: hidden; transform: translateY(8px); transition: .16s ease; }
        .notification-menu:hover .notification-panel, .notification-menu:focus-within .notification-panel { opacity: 1; visibility: visible; transform: translateY(0); }
        .notification-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 10px 10px; border-bottom: 1px solid #edf2fa; color: var(--ink); font-weight: 900; }
        .notification-read { border: 0; background: transparent; color: #526995; cursor: pointer; font-weight: 700; font-size: 13px; white-space: nowrap; }
        .notification-read:hover { color: var(--brand-red); }
        .notification-list { max-height: 320px; overflow: auto; padding: 4px 0; }
        .notification-item { display: block !important; min-height: auto !important; padding: 10px !important; border-radius: 7px; color: var(--ink) !important; text-decoration: none; }
        .notification-item::before { display: none; }
        .notification-item:hover { background: #f7fbff; color: var(--ink) !important; }
        .notification-item.unread { background: #fff7f7; }
        .notification-title { display: block; font-size: 14px; font-weight: 900; line-height: 1.35; }
        .notification-text { display: block; margin-top: 3px; color: #6f82a8; font-size: 13px; font-weight: 600; line-height: 1.35; white-space: normal; }
        .notification-time { display: block; margin-top: 5px; color: #9aa9c5; font-size: 12px; font-weight: 700; }
        .notification-empty { padding: 18px 10px; color: #8da0c7; font-weight: 700; text-align: center; }
        .account-link { width: 50px; height: 50px; border-radius: 50%; padding: 0 !important; justify-content: center; border: 4px solid #e2e6ec !important; position: relative; color: transparent !important; overflow: hidden; }
        .account-link::before { content: ""; width: 16px; height: 16px; border-radius: 50%; background: #c7ccd5; position: absolute; top: 8px; left: 50%; transform: translateX(-50%); }
        .account-link::after { content: ""; width: 31px; height: 21px; border-radius: 18px 18px 0 0; background: #c7ccd5; position: absolute; bottom: 6px; left: 50%; transform: translateX(-50%); }
        .account-link.has-avatar::before, .account-link.has-avatar::after { display: none; }
        .account-link img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .account-menu { position: relative; display: inline-flex; align-items: center; }
        .account-menu-panel { position: absolute; top: calc(100% + 10px); right: 0; width: 236px; padding: 8px; border: 1px solid #dfe8f6; border-radius: 8px; background: #fff; box-shadow: 0 18px 36px rgba(65, 89, 132, .16); opacity: 0; visibility: hidden; transform: translateY(8px); transition: .16s ease; }
        .account-menu:hover .account-menu-panel, .account-menu:focus-within .account-menu-panel { opacity: 1; visibility: visible; transform: translateY(0); }
        .account-menu-panel a, .account-menu-panel button { display: flex; width: 100%; min-height: 40px; align-items: center; padding: 0 12px; border: 0; border-radius: 6px; color: #526995; background: transparent; text-align: left; text-decoration: none; font-size: 15px; font-weight: 700; cursor: pointer; }
        .account-menu-panel a::before, .account-menu-panel button::before { display: none; }
        .account-menu-panel a:hover, .account-menu-panel button:hover, .account-menu-panel .active { color: var(--brand-red); background: #f7fbff; }
        .account-menu-name { padding: 8px 12px 10px; border-bottom: 1px solid #edf2fa; margin-bottom: 6px; color: var(--ink); font-weight: 800; line-height: 1.35; }
        .account-menu-name small { display: block; color: var(--muted); font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .page { max-width: 1360px; margin: 0 auto; padding: 24px 22px 44px; }
        .panel { background: var(--panel); border: 1px solid var(--line); border-radius: 8px; padding: 20px; margin-bottom: 16px; box-shadow: 0 14px 34px rgba(61, 84, 130, .06); }
        .hero { background: linear-gradient(90deg, rgba(25,17,15,.92), rgba(25,17,15,.74)), url('https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?auto=format&fit=crop&w=1400&q=80') center/cover; color: white; border-radius: 8px; padding: 42px; margin-bottom: 16px; display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(260px, .8fr); gap: 24px; align-items: center; min-height: 360px; }
        .hero h1 { margin: 0 0 10px; font-size: 34px; line-height: 1.15; }
        .hero p { margin: 0; color: #cbd5e1; line-height: 1.55; }
        .hero-box { border: 1px solid rgba(255,255,255,.16); border-radius: 8px; padding: 18px; background: rgba(255,255,255,.06); }
        .actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin: 12px 0; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 36px; padding: 8px 12px; border-radius: 6px; border: 1px solid #d1d5db; background: white; color: #111827; text-decoration: none; cursor: pointer; font-size: 14px; }
        .btn:hover { background: #f3f4f6; }
        .btn-primary { background: var(--brand-red); border-color: var(--brand-red); color: white; }
        .btn-primary:hover { background: #c61712; }
        .btn-danger { color: #b91c1c; border-color: #fecaca; }
        input, select { min-height: 36px; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: white; }
        table { border-collapse: collapse; width: 100%; background: white; }
        th, td { border: 1px solid #e5e7eb; padding: 10px; text-align: left; }
        th { background: #f9fafb; }
        .muted { color: var(--muted); }
        .section-title { display: flex; align-items: end; justify-content: space-between; gap: 12px; margin: 22px 0 12px; }
        .section-title h2 { margin: 0; }
        .movie-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 14px; }
        .movie-card { background: #fff; border: 1px solid var(--line); border-radius: 8px; overflow: hidden; display: flex; flex-direction: column; min-height: 100%; box-shadow: 0 14px 34px rgba(61, 84, 130, .06); }
        .poster { aspect-ratio: 3 / 4; background: #241a17; color: white; display: flex; align-items: center; justify-content: center; padding: 18px; text-align: center; font-weight: 700; }
        .poster img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .movie-card-body { padding: 14px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
        .movie-card h3 { margin: 0; font-size: 18px; }
        .movie-card p { margin: 0; line-height: 1.45; }
        .tag { display: inline-flex; width: fit-content; border-radius: 999px; padding: 4px 9px; font-size: 12px; background: #ffe4e6; color: #be123c; }
        .feature-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin: 16px 0; }
        .feature { background: #fff; border: 1px solid var(--line); border-radius: 8px; padding: 16px; }
        .feature h3 { margin: 0 0 8px; }
        .film-detail { display: grid; grid-template-columns: 240px minmax(0, 1fr); gap: 22px; align-items: start; }
        .film-detail .poster { border-radius: 8px; overflow: hidden; }
        .showtime-table td:last-child { min-width: 180px; }
        .status-pill { display: inline-flex; padding: 5px 9px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: 12px; }
        .ticket-list { display: grid; gap: 12px; }
        .ticket-card { border-left: 5px solid #d82027; }
        .qr-box { display: inline-block; padding: 14px; border: 1px solid #eadfce; border-radius: 8px; background: white; }
        .notice { color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 10px 12px; border-radius: 6px; }
        .error { color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; padding: 10px 12px; border-radius: 6px; }
        .booking-lock-backdrop { position: fixed; inset: 0; z-index: 80; display: flex; align-items: center; justify-content: center; padding: 22px; background: rgba(7, 23, 53, .58); }
        .booking-lock-dialog { width: min(480px, 100%); border-radius: 8px; background: #fff; box-shadow: 0 26px 70px rgba(7, 23, 53, .28); overflow: hidden; }
        .booking-lock-head { padding: 18px 22px; background: #fff7ed; border-bottom: 1px solid #fed7aa; color: #9a3412; font-weight: 900; font-size: 20px; }
        .booking-lock-body { padding: 22px; color: var(--ink); line-height: 1.55; font-size: 16px; }
        .booking-lock-body p { margin: 0 0 10px; }
        .booking-lock-actions { display: flex; justify-content: flex-end; gap: 10px; padding: 0 22px 22px; }
        .booking-lock-actions button { min-height: 38px; padding: 8px 14px; border-radius: 6px; border: 1px solid var(--brand-red); background: var(--brand-red); color: #fff; cursor: pointer; font-weight: 700; }
        .site-footer { background:#071735;color:#cbd5e1;padding:22px 20px;margin-top:20px; }
        .site-footer-inner { max-width:1360px;margin:0 auto;display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap; }
        @media (max-width: 1500px) {
            .topbar-inner { grid-template-columns: 1fr; padding: 16px 18px; gap: 12px; justify-items: center; }
            .nav-links, .nav-actions { justify-content: center; flex-wrap: wrap; }
        }
        @media (max-width: 720px) {
            .nav-links { gap: 12px; }
            .nav-links a, .nav-links button { font-size: 14px; }
            .search-pill { width: min(100%, 320px); }
            .hero { grid-template-columns: 1fr; padding: 24px; }
            .hero h1 { font-size: 28px; }
            .film-detail { grid-template-columns: 1fr; }
            table { display: block; overflow-x: auto; }
        }
    </style>
    @stack('styles')
    @php
        $isAccountPage = request()->routeIs('profile.edit', 'phim.xemsau.danhsach', 'datve.danhsachve', 'profile.lichsugiaodich');
    @endphp
    @if ($isAccountPage)
        <link rel="stylesheet" href="{{ asset('css/account.css') }}?v={{ filemtime(public_path('css/account.css')) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ filemtime(public_path('css/home.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/cinema-pages.css') }}?v={{ filemtime(public_path('css/cinema-pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/user-flows.css') }}?v={{ filemtime(public_path('css/user-flows.css')) }}">
    @if ($isAccountPage)
        <link rel="stylesheet" href="{{ asset('css/account-ledger.css') }}?v={{ filemtime(public_path('css/account-ledger.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/account-navigation.css') }}?v={{ filemtime(public_path('css/account-navigation.css')) }}">
    @endif
    @stack('page_styles')
</head>
<body class="cinema-home {{ request()->is('/') ? '' : 'cinema-inner' }} @yield('body_class')">
    @php
        $thongBaoGanDay = auth()->check()
            ? auth()->user()->notifications()->latest()->limit(8)->get()
            : collect();
        $soThongBaoChuaDoc = auth()->check()
            ? auth()->user()->unreadNotifications()->count()
            : 0;
    @endphp
    <header class="topbar">
        <div class="topbar-inner">
            <nav class="nav-links primary-nav">
                <a href="{{ url('/') }}" class="{{ request()->is('/') ? 'active' : '' }}">Đặt vé phim chiếu rạp</a>
                <a href="{{ url('/lich-chieu') }}" class="{{ request()->is('lich-chieu*') ? 'active' : '' }}">Lịch chiếu</a>
                <a href="{{ route('baophong.create') }}" class="{{ request()->routeIs('baophong.*') ? 'active' : '' }}">Đặt bao phòng chiếu</a>
                <div class="menu-item">
                    <a href="{{ url('/phim') }}" class="{{ request()->is('phim', 'phim/*', 'dat-ve*') ? 'active' : '' }}">Phim</a>
                    <div class="menu-dropdown">
                        <a href="{{ url('/phim?trang_thai=dang_chieu') }}">Đang chiếu</a>
                        <a href="{{ url('/phim?trang_thai=sap_chieu') }}">Sắp chiếu</a>
                        <a href="{{ url('/phim?chieu_som=1') }}">Chiếu sớm</a>
                        <a href="{{ url('/phim?thang=' . now()->format('Y-m')) }}">Phim tháng {{ now()->format('m/Y') }}</a>
                        <a href="{{ url('/phim?tag=tieng-viet') }}">Phim Việt Nam</a>
                    </div>
                </div>
                <a href="{{ url('/rap') }}" class="{{ request()->is('rap*') ? 'active' : '' }}">Rạp</a>
            </nav>

            <a class="brand" href="{{ url('/') }}">CineViet</a>

            <nav class="nav-links nav-actions">
                <form class="search-pill" method="GET" action="{{ url('/phim') }}">
                    <span>⌕</span>
                    <input type="text" name="keyword" aria-label="Tìm kiếm phim" placeholder="Từ khóa tìm kiếm..." value="{{ request('keyword') }}">
                </form>
                @auth
                    @php($avatarUrl = auth()->user()->avatarUrl())
                    <div class="notification-menu">
                        <button class="notification-button" type="button" aria-label="Thông báo">🔔</button>
                        @if ($soThongBaoChuaDoc > 0)
                            <span class="notification-badge">{{ $soThongBaoChuaDoc > 9 ? '9+' : $soThongBaoChuaDoc }}</span>
                        @endif
                        <div class="notification-panel">
                            <div class="notification-head">
                                <span>Thông báo</span>
                                @if ($soThongBaoChuaDoc > 0)
                                    <form method="POST" action="{{ route('thongbao.dadoc') }}">
                                        @csrf
                                        <button class="notification-read" type="submit">Đã đọc</button>
                                    </form>
                                @endif
                            </div>
                            <div class="notification-list">
                                @forelse ($thongBaoGanDay as $thongBao)
                                    <a class="notification-item {{ $thongBao->read_at ? '' : 'unread' }}" href="{{ url($thongBao->data['url'] ?? '/ve-cua-toi') }}">
                                        <span class="notification-title">{{ $thongBao->data['tieu_de'] ?? 'Thông báo' }}</span>
                                        <span class="notification-text">{{ $thongBao->data['noi_dung'] ?? '' }}</span>
                                        <span class="notification-time">{{ $thongBao->created_at->diffForHumans() }}</span>
                                    </a>
                                @empty
                                    <div class="notification-empty">Chưa có thông báo.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                    <div class="account-menu">
                        <button class="account-link {{ $avatarUrl ? 'has-avatar' : '' }}" type="button" aria-label="Menu tài khoản">
                            @if ($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="" style="object-position: {{ auth()->user()->avatarObjectPosition() }}; transform: scale({{ auth()->user()->avatarScale() }}); transform-origin: center;">
                            @else
                                Tài khoản
                            @endif
                        </button>
                        <div class="account-menu-panel">
                            <div class="account-menu-name">
                                {{ auth()->user()->username ?? auth()->user()->name }}
                                <small>{{ auth()->user()->email }}</small>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="{{ request()->is('profile*') ? 'active' : '' }}">Tài khoản</a>
                            <a href="{{ url('/ve-cua-toi') }}" class="{{ request()->is('ve-cua-toi*') ? 'active' : '' }}">Vé của tôi</a>
                            <a href="{{ route('baophong.index') }}">Đơn bao phòng của tôi</a>
                            <a href="{{ route('profile.lichsugiaodich') }}" class="{{ request()->is('lich-su-giao-dich') ? 'active' : '' }}">Lịch sử giao dịch</a>
                            <a href="{{ url('/phim-xem-sau') }}" class="{{ request()->is('phim-xem-sau*') ? 'active' : '' }}">Xem sau</a>

                            <a href="{{ url('/ho-tro') }}" class="{{ request()->is('ho-tro*') ? 'active' : '' }}">Hỗ trợ</a>
                        
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit">Đăng xuất</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a class="icon-link" href="{{ url('/ho-tro') }}">? Hỗ trợ</a>
                    <a class="account-link" href="{{ route('login') }}">Đăng nhập</a>
                @endauth
            </nav>
        </div>
    </header>

    @include('partials.cinema_banner')

    <main class="page">
        @if (session('canh_bao_dat_ve'))
            @php($canhBaoDatVe = session('canh_bao_dat_ve'))
            <div class="booking-lock-backdrop" id="booking-lock-modal" role="dialog" aria-modal="true" aria-labelledby="booking-lock-title">
                <div class="booking-lock-dialog">
                    <div class="booking-lock-head" id="booking-lock-title">
                        {{ $canhBaoDatVe['tieu_de'] ?? 'Thông báo bán vé' }}
                    </div>
                    <div class="booking-lock-body">
                        <p>{{ $canhBaoDatVe['noi_dung'] ?? '' }}</p>
                        @if (! empty($canhBaoDatVe['ghi_chu']))
                            <p class="muted">{{ $canhBaoDatVe['ghi_chu'] }}</p>
                        @endif
                    </div>
                    <div class="booking-lock-actions">
                        <button type="button" onclick="document.getElementById('booking-lock-modal')?.remove()">Đã hiểu</button>
                    </div>
                </div>
            </div>
        @endif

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

        @if ($isAccountPage)
            <div id="account-shell" data-account-shell>
                @include('profile.partials.account_header', ['activeTab' => match (request()->route()->getName()) {
                    'phim.xemsau.danhsach' => 'saved',
                    'datve.danhsachve' => 'tickets',
                    'profile.lichsugiaodich' => 'transactions',
                    default => 'account',
                }])
                <div class="account-panel-wrap">
                    <div class="account-load-bar" aria-hidden="true"></div>
                    <p id="account-navigation-status" class="account-sr-only" role="status" aria-live="polite"></p>
                    <div id="account-navigation-error" class="account-navigation-error" role="alert" hidden></div>
                    <section id="account-panel" tabindex="-1" aria-label="Nội dung tài khoản">
                        @yield('noi_dung')
                    </section>
                </div>
            </div>
        @else
            @yield('noi_dung')
        @endif
    </main>
    <footer class="site-footer">
        <div class="site-footer-inner">
            <div><strong style="color:white">CineViet</strong><br>Đặt vé, combo, QR và lịch chiếu trực tuyến.</div>
            <div>Hotline demo: 1900 0000<br>Email: hotro@rapdemo.test</div>
        </div>
    </footer>
    @stack('scripts')
    <script src="{{ asset('js/user-flows.js') }}?v={{ filemtime(public_path('js/user-flows.js')) }}" defer></script>
    @if ($isAccountPage)
        <script type="module" src="{{ asset('js/account-tabs.js') }}?v={{ filemtime(public_path('js/account-tabs.js')) }}"></script>
    @endif
</body>
</html>
