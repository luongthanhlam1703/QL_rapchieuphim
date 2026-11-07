@extends('layouts.user')

@section('body_class', 'closed-page')

@section('tieu_de', 'Đã ngừng bán vé online')

@push('styles')
    <style>
        .online-closed-page { min-height: 620px; display: grid; place-items: center; padding: 28px 0 48px; background: #fff7f5; margin: -24px calc(50% - 50vw) -44px; }
        .online-closed-card { width: min(620px, calc(100vw - 32px)); padding: 28px; border: 1px solid #fecaca; border-radius: 8px; background: #fff; text-align: center; box-shadow: 0 22px 60px rgba(127, 29, 29, .08); }
        .closed-icon { width: 50px; height: 50px; margin: 0 auto 16px; border-radius: 50%; display: grid; place-items: center; background: #fee2e2; color: #dc2626; font-size: 28px; font-weight: 900; }
        .closed-kicker { margin: 0 0 10px; color: #991b1b; font-size: 13px; font-weight: 900; letter-spacing: 2px; text-transform: uppercase; }
        .online-closed-card h1 { margin: 0 0 12px; color: var(--ink); font-size: 28px; line-height: 1.15; }
        .closed-message { margin: 0 auto 12px; max-width: 470px; color: #6b2c2c; font-size: 16px; line-height: 1.55; }
        .closed-strong { margin: 0 0 22px; color: #111827; font-weight: 800; }
        .ticket-preview { margin: 0 auto 18px; padding: 22px; border-radius: 8px; background: #3f3f3f; color: #fff; text-align: left; display: grid; grid-template-columns: 76px minmax(0, 1fr) auto; gap: 16px; align-items: center; position: relative; overflow: hidden; }
        .ticket-preview::before, .ticket-preview::after { content: ""; position: absolute; left: 18px; right: 18px; height: 5px; background: repeating-linear-gradient(90deg, rgba(255,255,255,.2) 0 10px, transparent 10px 28px); }
        .ticket-preview::before { top: 12px; }
        .ticket-preview::after { bottom: 12px; }
        .ticket-poster { width: 76px; height: 100px; border-radius: 7px; background: #2b2b2b; overflow: hidden; display: grid; place-items: center; color: #ddd; font-size: 12px; font-weight: 800; text-align: center; }
        .ticket-poster img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .ticket-info { min-width: 0; }
        .ticket-format { display: inline-flex; margin-bottom: 8px; padding: 5px 10px; border-radius: 999px; background: rgba(255,255,255,.12); color: #e5e7eb; font-size: 12px; font-weight: 900; letter-spacing: 1px; text-transform: uppercase; }
        .ticket-title { margin: 0 0 8px; font-size: 22px; font-weight: 900; color: #fff; overflow-wrap: anywhere; }
        .ticket-meta { margin: 0; color: #d1d5db; font-weight: 700; line-height: 1.5; }
        .closed-stamp { transform: rotate(-8deg); padding: 8px 14px; border-radius: 5px; background: #e11d48; color: #fff; font-weight: 900; letter-spacing: 2px; box-shadow: 0 8px 16px rgba(0,0,0,.22); white-space: nowrap; }
        .closed-safe { margin: 18px 0 20px; padding: 13px 16px; border: 1px solid #86efac; border-radius: 8px; background: #dcfce7; color: #14532d; font-weight: 700; text-align: left; }
        .closed-safe strong { color: #052e16; }
        .closed-actions { display: grid; gap: 10px; }
        .closed-back { min-height: 54px; border: 1px solid #fecaca; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: #111827; background: #fff; text-decoration: none; font-weight: 900; }
        .closed-back:hover { background: #fff7f7; }
        @media (max-width: 640px) {
            .online-closed-card { padding: 22px 16px; }
            .ticket-preview { grid-template-columns: 58px minmax(0, 1fr); }
            .ticket-poster { width: 58px; height: 78px; }
            .closed-stamp { grid-column: 1 / -1; width: fit-content; justify-self: end; }
        }
    </style>
@endpush

@section('noi_dung')
    @php
        $thoiGianBatDau = app(\App\Services\SuatChieuKhaDungService::class)->thoiGianBatDau($suatChieu);
        $phim = $suatChieu->phim;
        $phong = $suatChieu->phongChieu;
        $chiNhanh = $phong?->chiNhanh;
        $daBatDau = app(\App\Services\SuatChieuKhaDungService::class)->daBatDau($suatChieu);
    @endphp

    <section class="online-closed-page">
        <div class="online-closed-card">
            <div class="closed-icon">⏱</div>
            <p class="closed-kicker">{{ $daBatDau ? 'Đã khóa bán vé' : 'Đã ngừng bán online' }}</p>
            <h1>{{ $daBatDau ? 'Suất này đã bắt đầu' : 'Suất này đã ngừng bán vé online' }}</h1>
            <p class="closed-message">
                Suất {{ $thoiGianBatDau->format('H:i') }} · {{ $thoiGianBatDau->locale('vi')->isoFormat('dddd') }} · {{ $thoiGianBatDau->format('d/m') }}
                {{ $daBatDau ? 'đã bắt đầu nên hệ thống đã khóa bán vé.' : 'sắp chiếu nên rạp đã đóng bán vé online.' }}
            </p>
            @if (! $daBatDau)
                <p class="closed-strong">Bạn vẫn có thể mua vé trực tiếp tại quầy của rạp.</p>
            @endif

            <div class="ticket-preview">
                <div class="ticket-poster">
                    @if ($phim?->poster)
                        <img src="{{ $phim->poster }}" alt="{{ $phim->ten_phim }}">
                    @else
                        {{ $phim?->ten_phim }}
                    @endif
                </div>
                <div class="ticket-info">
                    <span class="ticket-format">{{ $suatChieu->dinh_dang ?? '2D' }} · {{ $suatChieu->ngon_ngu_hien_thi ?? 'Phụ đề Việt' }}</span>
                    <h2 class="ticket-title">{{ $phim?->ten_phim }}</h2>
                    <p class="ticket-meta">
                        {{ $thoiGianBatDau->format('H:i') }} · {{ $thoiGianBatDau->format('d/m/Y') }} · {{ $chiNhanh?->ten_chi_nhanh }}<br>
                        {{ $phong?->ten_phong }}
                    </p>
                </div>
                <div class="closed-stamp">NGỪNG BÁN</div>
            </div>

            <div class="closed-safe">
                <strong>Chưa trừ tiền của bạn.</strong> Bạn chưa bị tính bất kỳ khoản nào cho suất này.
            </div>

            <div class="closed-actions">
                <a class="closed-back" href="{{ $urlQuayLai }}">← Quay lại chọn suất chiếu</a>
            </div>
        </div>
    </section>
@endsection
