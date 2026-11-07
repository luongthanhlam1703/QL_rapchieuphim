<div class="welcome-content">
    <span class="welcome-check" aria-hidden="true">✓</span>
    <span class="badge">Đăng nhập thành công</span>
    <h2 id="welcome-heading" tabindex="-1">Xin chào, <span>{{ $nhanVien->ho_ten }}</span>!</h2>
    <p class="welcome-role">{{ $tenVaiTro }}</p>
    <p class="welcome-message">Chào mừng bạn trở lại CineViet.<br>Tiếp tục để vào khu vực làm việc của bạn.</p>
    <form method="POST" action="{{ route('staff.continue') }}" data-welcome-action="continue">
        @csrf
        <button class="btn" type="submit">TIẾP TỤC <span aria-hidden="true">→</span></button>
    </form>
    <form method="POST" action="{{ route('staff.logout') }}" data-welcome-action="logout">
        @csrf
        <button class="welcome-logout" type="submit">Đăng xuất</button>
    </form>
</div>
