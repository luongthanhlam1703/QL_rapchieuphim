@push('styles')
    <style>
        .page { max-width: none; padding: 0 0 44px; }
        .account-hero { background: var(--soft); border-bottom: 1px solid var(--line); }
        .account-cover { height: 118px; background: linear-gradient(rgba(0,0,0,.62), rgba(0,0,0,.62)), url('https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?auto=format&fit=crop&w=1600&q=80') center/cover; }
        .account-inner { max-width: 920px; margin: 0 auto; padding: 0 22px; }
        .account-heading { display: flex; align-items: center; gap: 24px; min-height: 112px; margin-top: -58px; }
        .account-avatar { width: 154px; height: 154px; flex: 0 0 auto; border-radius: 50%; border: 9px solid #f1f3f7; background: #fff; display: grid; place-items: center; box-shadow: 0 2px 0 rgba(7,23,53,.04); overflow: hidden; }
        .account-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; will-change: transform, object-position; }
        .account-avatar-icon { width: 118px; height: 118px; border-radius: 50%; background: #eef0f4; position: relative; overflow: hidden; }
        .account-avatar-icon::before { content: ""; position: absolute; width: 54px; height: 54px; border-radius: 50%; left: 50%; top: 14px; transform: translateX(-50%); background: #d6d8dd; }
        .account-avatar-icon::after { content: ""; position: absolute; width: 92px; height: 58px; left: 50%; bottom: 10px; transform: translateX(-50%); border-radius: 58px 58px 18px 18px; background: #d6d8dd; }
        .account-title { padding-top: 42px; min-width: 0; }
        .account-title h1 { margin: 0; color: var(--ink); font-size: 34px; line-height: 1.1; letter-spacing: 0; overflow-wrap: anywhere; }
        .account-title-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .rank-badge { display: inline-flex; min-height: 34px; align-items: center; padding: 0 13px; border-radius: 999px; background: #fff4ce; color: #8a5b00; font-size: 16px; font-weight: 900; box-shadow: inset 0 0 0 1px #ffe49d; }
        .rank-progress { width: min(360px, 100%); margin-top: 14px; }
        .rank-progress-track { height: 8px; border-radius: 999px; background: var(--line); overflow: hidden; }
        .rank-progress-fill { height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--brand-red), #25c083); }
        .rank-progress-text { margin-top: 7px; color: var(--muted); font-size: 14px; font-weight: 700; }
        .account-nav { display: flex; align-items: stretch; gap: 28px; min-height: 74px; margin-top: 6px; border-bottom: 1px solid var(--line); }
        .account-tab { position: relative; display: inline-flex; align-items: center; min-height: 74px; color: var(--muted); text-decoration: none; font-size: 18px; font-weight: 700; }
        .account-tab.active { color: var(--ink); }
        .account-tab.active::after { content: ""; position: absolute; left: 0; right: 0; bottom: -1px; height: 2px; background: var(--brand-red); }
        .account-tab.has-menu::before { content: none; order: 2; margin-left: 9px; font-size: 17px; color: currentColor; }
        .profile-menu { position: relative; display: inline-flex; }
        .profile-menu-panel { position: absolute; top: calc(100% - 2px); left: 20px; width: 184px; padding: 12px 0; border: 1px solid var(--line); border-radius: 6px; background: #fff; box-shadow: 0 14px 34px rgba(61,84,130,.08); opacity: 0; visibility: hidden; transform: translateY(8px); transition: .16s ease; z-index: 5; }
        .profile-menu:hover .profile-menu-panel, .profile-menu:focus-within .profile-menu-panel { opacity: 1; visibility: visible; transform: translateY(0); }
        .profile-menu-panel a { display: block; padding: 10px 28px; color: var(--muted); text-decoration: none; font-size: 17px; font-weight: 600; }
        .profile-menu-panel a:hover { color: var(--ink); background: var(--soft); }
        .profile-content { max-width: 920px; margin: 40px auto 0; padding: 0 22px; }
        .profile-card { background: #fff; border: 1px solid var(--line); border-radius: 8px; padding: 30px; box-shadow: 0 14px 34px rgba(61,84,130,.05); }
        .profile-card + .profile-card, .profile-card + .profile-grid-list { margin-top: 18px; }
        .profile-grid-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; }
        @media (max-width: 780px) {
            .account-heading { align-items: flex-end; gap: 16px; }
            .account-avatar { width: 118px; height: 118px; border-width: 7px; }
            .account-avatar-icon { width: 88px; height: 88px; }
            .account-avatar-icon::before { width: 40px; height: 40px; top: 10px; }
            .account-avatar-icon::after { width: 70px; height: 42px; }
            .account-title h1 { font-size: 28px; }
            .account-nav { gap: 18px; overflow-x: auto; }
            .account-tab { font-size: 16px; white-space: nowrap; }
            .profile-card { padding: 22px; }
        }
    </style>
@endpush
