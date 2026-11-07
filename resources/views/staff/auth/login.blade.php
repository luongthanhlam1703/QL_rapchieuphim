<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Đăng nhập nhân viên · CineViet</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; padding: 32px 20px; font-family: Arial, sans-serif; color: #d8dfea; background: radial-gradient(ellipse at 50% 65%, #b77a0710, transparent 58%), radial-gradient(circle, #28324755 1px, transparent 1px), #080b11; background-size: auto, 24px 24px, auto; }
        button, input { font: inherit; }
        button { cursor: pointer; }
        .login-wrap { width: 100%; max-width: 552px; margin: 0 auto; }
        .brand { text-align: center; margin-bottom: 26px; }
        .badge { display: inline-block; padding: 6px 24px; border: 1px solid #64470b; border-radius: 99px; background: #f5a9000d; color: #ffbf17; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        h1 { margin: 15px 0 8px; color: #fff; font-size: 36px; font-weight: 900; letter-spacing: -1.6px; }
        h1 span { color: #f5a20a; }
        .brand p { max-width: 385px; margin: auto; color: #8f9cb0; font-size: 13px; line-height: 1.6; }
        .login-panel { position: relative; padding: 28px; border: 1px solid #263045; border-radius: 22px; background: #0f1523; box-shadow: 0 22px 70px #0005; overflow: hidden; }
        .login-panel::before { content: ''; position: absolute; top: 0; left: 15%; right: 15%; height: 2px; background: linear-gradient(90deg, transparent, #e4a61780, transparent); }
        fieldset { min-width: 0; margin: 0; padding: 0; border: 0; }
        legend, .field-label { color: #bec8d7; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .25px; }
        legend { margin-bottom: 16px; }
        .role-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 9px; }
        .role-option { position: relative; min-width: 0; cursor: pointer; }
        .role-option input { position: absolute; width: 1px; height: 1px; opacity: 0; }
        .role-card { display: flex; flex-direction: column; min-height: 86px; padding: 11px 9px; border: 1px solid #273247; border-radius: 11px; background: #111927; transition: border-color .15s, background .15s; }
        .role-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; gap: 3px; color: #8e9fb7; }
        .admin-icon { width: 17px; height: 17px; flex-shrink: 0; }
        .role-tag { padding: 2px 4px; border: 1px solid #566b8b; border-radius: 3px; font-size: 8px; color: #a9bedd; }
        .role-card strong { font-size: 11px; line-height: 1.4; }
        .role-card small { margin-top: 3px; color: #8d9bb0; font-size: 9px; }
        .role-option:hover .role-card { border-color: #8c722d; background: #1b2030; }
        .role-option input:checked + .role-card { border-color: #e9a80d; background: linear-gradient(140deg, #f2b52920, #f2b52905); box-shadow: 0 0 18px #efab0712; }
        .role-option input:checked + .role-card .role-top { color: #ffbf1a; }
        .role-option input:focus-visible + .role-card { outline: 2px solid #ffca43; outline-offset: 3px; }
        .selected-role { display: flex; gap: 11px; align-items: center; min-height: 52px; padding: 10px 12px; margin-top: 12px; border: 1px solid #5a451b; border-radius: 11px; background: #121a29; }
        .selected-icon { display: grid; place-items: center; width: 30px; height: 30px; flex-shrink: 0; border-radius: 7px; background: #f5b20b15; color: #ffc31b; }
        .selected-role p { margin: 0; font-size: 11px; line-height: 1.5; }
        .selected-role strong { color: #ffc31b; }
        .selected-role small { color: #8f9cb0; font-size: 9px; text-transform: uppercase; margin-right: 5px; }
        .selected-role .role-description { color: #a6b3c6; font-size: 10px; }
        .credentials { margin-top: 24px; padding-top: 23px; border-top: 1px solid #253044; }
        .field { margin-bottom: 19px; }
        .field-label { display: block; margin-bottom: 9px; }
        .input-wrap { display: flex; align-items: center; gap: 10px; min-height: 45px; padding: 0 12px; border: 1px solid #334158; border-radius: 10px; background: #101829; color: #8d9eb6; }
        .input-wrap:focus-within { border-color: #e9a80d; box-shadow: 0 0 0 3px #e9a80d10; }
        .input-wrap svg { width: 16px; height: 16px; flex-shrink: 0; }
        .input-wrap input { width: 100%; min-width: 0; min-height: 43px; border: 0; outline: 0; background: transparent; color: #edf1f8; font-size: 13px; }
        input::placeholder { color: #61718a; opacity: 1; }
        .password-toggle { display: grid; place-items: center; border: 0; padding: 7px 0 7px 7px; background: transparent; color: #8d9eb6; }
        .password-toggle:hover { color: #ffc31b; }
        .remember { display: flex; gap: 8px; align-items: center; margin: 3px 0 23px; color: #94a3ba; font-size: 11px; cursor: pointer; }
        .remember input { margin: 0; width: 15px; height: 15px; accent-color: #f5b20b; }
        .btn { display: flex; justify-content: center; align-items: center; gap: 12px; width: 100%; min-height: 48px; border: 0; border-radius: 11px; background: linear-gradient(100deg, #e89500, #ffb30b); color: #181304; font-size: 13px; font-weight: 800; box-shadow: 0 6px 20px #f0a00015; }
        .btn:hover { background: #ffc336; }
        button:focus-visible, .remember input:focus-visible { outline: 2px solid #ffca43; outline-offset: 4px; }
        .error { margin-bottom: 20px; padding: 12px 14px; border: 1px solid #903c49; border-radius: 10px; background: #e54d6512; color: #ffb8c3; font-size: 13px; line-height: 1.6; }
        .footer { margin: 18px 0 0; text-align: center; font-size: 10px; color: #67788f; line-height: 1.6; }
        [hidden] { display: none !important; }
        .btn:disabled { opacity: .65; cursor: wait; }
        .welcome-content { text-align: center; padding: 20px 0 8px; }
        .welcome-check { display: grid; place-items: center; width: 66px; height: 66px; margin: 0 auto 22px; border: 1px solid #a77b20; border-radius: 50%; background: #f5b20b12; color: #ffc31b; font-size: 32px; }
        .welcome-content h2 { margin: 24px 0 10px; font-size: 28px; line-height: 1.4; overflow-wrap: anywhere; }
        .welcome-content h2 span { color: #ffc31b; }
        .welcome-role { color: #c1ccdc; font-size: 14px; }
        .welcome-message { margin: 20px 0 28px; color: #8f9cb0; font-size: 13px; line-height: 1.8; }
        .welcome-logout { margin-top: 15px; padding: 10px 20px; border: 0; border-radius: 8px; background: transparent; color: #9aabc2; font-size: 12px; }
        .welcome-logout:hover { background: #ffffff08; color: #fff; }
        @media (max-width: 480px) { body { padding: 25px 14px; } .login-panel { padding: 22px 18px; } .role-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .role-card { min-height: 80px; } h1 { font-size: 32px; } }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
    </style>
</head>
<body>
    @php
        $roleDetails = [
            'admin' => ['Quản trị viên', 'Cấp 1', 'shield', 'Quản trị và thiết lập hệ thống rạp chiếu phim.'],
            'chu' => ['Chủ rạp', 'V.I.P', 'star', 'Theo dõi hoạt động và báo cáo kinh doanh của rạp.'],
            'quan_ly' => ['Manager', 'Cấp 2', 'users', 'Quản lý nhân viên và điều phối vận hành rạp.'],
            'thu_ngan' => ['Cashier POS', 'POS', 'building', 'Thanh toán vé và đồ ăn, thức uống tại quầy.'],
            'nhan_vien_ban_ve' => ['Ticket Staff', 'Vé', 'ticket', 'Hỗ trợ khách hàng và bán vé tại quầy.'],
            'nhan_vien_dich_vu' => ['Concession', 'F&B', 'gift', 'Phục vụ đồ ăn, thức uống và hỗ trợ dịch vụ.'],
            'nhan_vien_soat_ve' => ['Check-in', 'Gate', 'grid', 'Kiểm tra vé và hướng dẫn khách vào phòng chiếu.'],
            'ky_thuat_vien' => ['Projectionist', 'Tech', 'film', 'Theo dõi thiết bị và vận hành kỹ thuật phòng chiếu.'],
        ];
    @endphp
    <main class="login-wrap">
        <header class="brand">
            <span class="badge">Khu vực nội bộ</span>
            <h1>CINE<span>VIET</span></h1>
            <p>Đăng nhập tài khoản quản trị hoặc nhân viên để truy cập hệ thống vận hành rạp chiếu phim.</p>
        </header>
        <section class="login-panel" aria-label="Đăng nhập nhân viên">
            <div id="panel-content">
            @if ($nhanVien)
                @include('staff.auth.welcome')
            @else
            <div class="error" id="login-error" role="alert" @if (! $errors->any()) hidden @endif>{{ $errors->first() }}</div>
            <form id="login-form" method="POST" action="{{ url('/staff/login') }}">
                @csrf
                <fieldset>
                    <legend>Chọn chức vụ làm việc</legend>
                    <div class="role-grid">
                        @foreach ($vaiTros as $vaiTro => $tenVaiTro)
                            <label class="role-option">
                                <input type="radio" name="vai_tro" value="{{ $vaiTro }}" required @checked(old('vai_tro') === $vaiTro) data-label="{{ $tenVaiTro }}" data-description="{{ $roleDetails[$vaiTro][3] }}">
                                <span class="role-card">
                                    <span class="role-top">@include('admin.partials.icon', ['name' => $roleDetails[$vaiTro][2]])<span class="role-tag">{{ $roleDetails[$vaiTro][1] }}</span></span>
                                    <strong>{{ $tenVaiTro }}</strong>
                                    <small>{{ $roleDetails[$vaiTro][0] }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div class="selected-role" aria-live="polite">
                        <span class="selected-icon">@include('admin.partials.icon', ['name' => 'shield'])</span>
                        <div>
                            <p><small>Chức vụ đã chọn:</small> <strong id="selected-role-name">{{ $vaiTros[old('vai_tro')] ?? 'Chưa chọn chức vụ' }}</strong></p>
                            <p class="role-description" id="selected-role-description">{{ $roleDetails[old('vai_tro')][3] ?? 'Chọn chức vụ của bạn trước khi đăng nhập.' }}</p>
                        </div>
                    </div>
                </fieldset>
                <div class="credentials">
                    <div class="field">
                        <label class="field-label" for="email">Email công việc</label>
                        <div class="input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></svg>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nhanvien@cineviet.vn" required autocomplete="username">
                        </div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="password">Mật khẩu</label>
                        <div class="input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/></svg>
                            <input id="password" type="password" name="password" placeholder="Nhập mật khẩu của bạn" required autocomplete="current-password">
                            <button class="password-toggle" type="button" aria-label="Hiện mật khẩu" aria-pressed="false" aria-controls="password">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                    <p class="remember">Phiên nội bộ hết hạn sau 2 giờ không thao tác.</p>
                    <button class="btn" type="submit">ĐĂNG NHẬP HỆ THỐNG <span aria-hidden="true">→</span></button>
                </div>
            </form>
            @endif
            </div>
        </section>
        <p class="footer">CINEVIET · HỆ THỐNG QUẢN LÝ RẠP CHIẾU PHIM</p>
    </main>
    @if (session('staff_session_expired') || request()->boolean('expired'))
        <div id="staff-expiry-toast" role="alert" aria-live="assertive" style="position:fixed;top:24px;right:24px;z-index:9999;max-width:calc(100vw - 48px);padding:16px 20px;border-radius:12px;background:#fff3cd;color:#664d03;border:1px solid #ffecb5;box-shadow:0 8px 28px #0002">
            Phiên đăng nhập hết hạn, vui lòng đăng nhập lại.
            <button type="button" aria-label="Đóng thông báo" onclick="this.parentElement.remove()" style="margin-left:12px;border:0;background:transparent;cursor:pointer">×</button>
        </div>
    @endif
    @include('staff.partials.session')
    <script>
        function bindLoginForm() {
        document.querySelectorAll('input[name="vai_tro"]').forEach(input => {
            input.addEventListener('change', () => {
                document.getElementById('selected-role-name').textContent = input.dataset.label;
                document.getElementById('selected-role-description').textContent = input.dataset.description;
            });
        });
        document.querySelector('.password-toggle')?.addEventListener('click', function () {
            const password = document.getElementById('password');
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            this.setAttribute('aria-pressed', String(show));
            this.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        });
        document.getElementById('login-form')?.addEventListener('submit', async function (event) {
            event.preventDefault();
            const form = this;
            const button = form.querySelector('[type="submit"]');
            if (button.disabled) return;
            const error = document.getElementById('login-error');
            button.disabled = true;
            button.textContent = 'ĐANG ĐĂNG NHẬP…';
            error.hidden = true;
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' },
                    body: new FormData(form),
                    credentials: 'same-origin',
                });
                if (response.status === 419) {
                    // A fresh page provides a new CSRF token without replaying credentials.
                    window.location.replace(form.action);
                    return;
                }
                const data = await response.json();
                if (!response.ok) {
                    error.textContent = Object.values(data.errors || {}).flat()[0] || 'Không thể đăng nhập. Vui lòng thử lại.';
                    error.hidden = false;
                    return;
                }
                if (typeof data.html !== 'string') throw new Error('Invalid login response');
                document.getElementById('staff-expiry-toast')?.remove();
                form.querySelector('[name="password"]').value = '';
                const content = document.getElementById('panel-content');
                const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (!reducedMotion && content.animate) {
                    await content.animate([{ transform: 'translateX(0)', opacity: 1 }, { transform: 'translateX(-70px)', opacity: 0 }], { duration: 250, easing: 'ease-in', fill: 'forwards' }).finished;
                }
                content.innerHTML = data.html;
                content.getAnimations().forEach(animation => animation.cancel());
                if (!reducedMotion && content.animate) {
                    content.animate([{ transform: 'translateX(70px)', opacity: 0 }, { transform: 'translateX(0)', opacity: 1 }], { duration: 350, easing: 'ease-out' });
                }
                document.title = 'Chào mừng nhân viên · CineViet';
                document.getElementById('welcome-heading').focus({ preventScroll: true });
            } catch (failure) {
                error.textContent = 'Không thể kết nối. Vui lòng tải lại trang để kiểm tra trạng thái đăng nhập.';
                error.hidden = false;
            } finally {
                button.disabled = false;
                button.innerHTML = 'ĐĂNG NHẬP HỆ THỐNG <span aria-hidden="true">→</span>';
            }
        });
        }
        bindLoginForm();
        window.addEventListener('pageshow', event => {
            if (!event.persisted) return;
            document.querySelector('.login-wrap').getAnimations().forEach(animation => animation.cancel());
            const content = document.getElementById('panel-content');
            delete content.dataset.busy;
            content.querySelectorAll('button').forEach(button => button.disabled = false);
        });

        // Delegation also handles the welcome forms inserted after signing in.
        document.addEventListener('submit', async event => {
            const form = event.target.closest('form[data-welcome-action]');
            if (!form) return;
            event.preventDefault();
            const content = document.getElementById('panel-content');
            if (content.dataset.busy) return;
            content.dataset.busy = 'true';
            const buttons = content.querySelectorAll('button');
            buttons.forEach(button => button.disabled = true);
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const logout = form.dataset.welcomeAction === 'logout';
            const slideOut = async element => {
                if (!reducedMotion && element.animate) {
                    await element.animate([
                        { transform: 'translateX(0)', opacity: 1 },
                        { transform: `translateX(${logout ? 70 : -70}px)`, opacity: 0 },
                    ], { duration: 280, easing: 'ease-in', fill: 'forwards' }).finished;
                }
            };
            if (!logout) {
                try {
                    await slideOut(document.querySelector('.login-wrap'));
                    sessionStorage.setItem('staff-entry-transition', String(Date.now()));
                } catch (error) { /* Continue normally if animation or storage is unavailable. */ }
                HTMLFormElement.prototype.submit.call(form);
                return;
            }
            try {
                const response = await fetch(form.action, {
                    method: 'POST', body: new FormData(form), credentials: 'same-origin',
                    headers: { 'Accept': 'text/html' },
                });
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const nextContent = page.getElementById('panel-content');
                if (!response.ok || !nextContent || !page.getElementById('login-form')) {
                    // Also handles the existing expired-session logout confirmation.
                    window.location.assign(response.url);
                    return;
                }
                await slideOut(content);
                content.innerHTML = nextContent.innerHTML;
                content.getAnimations().forEach(animation => animation.cancel());
                bindLoginForm();
                document.title = page.title;
                if (!reducedMotion && content.animate) {
                    content.animate([
                        { transform: 'translateX(-70px)', opacity: 0 },
                        { transform: 'translateX(0)', opacity: 1 },
                    ], { duration: 350, easing: 'ease-out' });
                }
                content.querySelector('input[name="vai_tro"]')?.focus({ preventScroll: true });
            } catch (error) {
                // A reload reconciles the session if logout succeeded before a network interruption.
                window.location.reload();
            } finally {
                delete content.dataset.busy;
                buttons.forEach(button => button.disabled = false);
            }
        });
    </script>
</body>
</html>
