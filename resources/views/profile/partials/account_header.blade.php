@php
    $user = auth()->user();
    $activeTab = $activeTab ?? 'account';
    $avatarUrl = $user?->avatarUrl();
    $avatarX = $user?->avatar_position_x ?? 50;
    $avatarY = $user?->avatar_position_y ?? 50;
    $avatarScale = max(110, (int) ($user?->avatar_scale ?? 110));
    $tongChi = (int) ($user?->tong_tien_da_chi ?? 0);
    $capBac = $user?->capBacTheoChiTieu() ?? 'Đồng';
    $hangHienTai = $user?->hangKhachHangHienTai();
    $hangTiepTheo = $user?->hangKhachHangTiepTheo();

    if ($hangHienTai) {
        $capBac = $hangHienTai->ten_hang;
        $mocBatDauHang = $hangHienTai->muc_chi_tieu_tu;
        $mocLenHang = $hangTiepTheo?->muc_chi_tieu_tu;
        $phanTramHang = $mocLenHang
            ? max(0, min(100, (($tongChi - $mocBatDauHang) / max(1, $mocLenHang - $mocBatDauHang)) * 100))
            : 100;
        $conThieuLenHang = $mocLenHang ? max(0, $mocLenHang - $tongChi) : 0;
    } else {
        $mocLenHang = 500000;
        $phanTramHang = max(0, min(100, ($tongChi / $mocLenHang) * 100));
        $conThieuLenHang = max(0, $mocLenHang - $tongChi);
    }
@endphp

<section class="account-hero">
    <div class="account-cover"></div>
    <div class="account-inner">
        <div class="account-heading">
            <div class="account-avatar" aria-hidden="true">
                @if ($avatarUrl)
                    <img src="{{ $avatarUrl }}" alt="" style="object-position: {{ $avatarX }}% {{ $avatarY }}%; transform: scale({{ $avatarScale / 100 }}); transform-origin: center;">
                @else
                    <div class="account-avatar-icon"></div>
                @endif
            </div>
            <div class="account-title">
                <div class="account-title-row">
                    <h1>{{ $user->username ?? $user->name }}</h1>
                    <span class="rank-badge">{{ $capBac }}</span>
                </div>
                <div class="rank-progress">
                    <div class="rank-progress-track">
                        <div class="rank-progress-fill" style="width: {{ $phanTramHang }}%"></div>
                    </div>
                    <div class="rank-progress-text">
                        @if ($hangTiepTheo)
                            Còn {{ number_format($conThieuLenHang, 0, ',', '.') }} đ để lên {{ $hangTiepTheo->ten_hang }}
                        @else
                            Bạn đang ở hạng cao nhất
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <nav class="account-nav" aria-label="Khu vực tài khoản">
            <div class="profile-menu">
                <a class="account-tab has-menu {{ $activeTab === 'account' ? 'active' : '' }}" href="{{ route('profile.edit') }}" @if ($activeTab === 'account') aria-current="page" @endif>Tài khoản</a>
                <div class="profile-menu-panel">
                    <a href="{{ route('profile.edit') }}#account-info">Quản lý tài khoản</a>
                    <a href="{{ route('profile.edit') }}#password-form">Đổi mật khẩu</a>
                </div>
            </div>
            <a class="account-tab {{ $activeTab === 'saved' ? 'active' : '' }}" href="{{ url('/phim-xem-sau') }}" @if ($activeTab === 'saved') aria-current="page" @endif>Phim đã lưu</a>
            <a class="account-tab {{ $activeTab === 'tickets' ? 'active' : '' }}" href="{{ url('/ve-cua-toi') }}" @if ($activeTab === 'tickets') aria-current="page" @endif>Vé</a>
            <a class="account-tab {{ $activeTab === 'transactions' ? 'active' : '' }}" href="{{ route('profile.lichsugiaodich') }}" @if ($activeTab === 'transactions') aria-current="page" @endif>Lịch sử giao dịch</a>
        </nav>
    </div>
</section>
