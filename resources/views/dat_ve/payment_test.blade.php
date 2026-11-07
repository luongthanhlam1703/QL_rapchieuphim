@extends('layouts.user')

@section('body_class', 'flow-page gateway-flow')

@section('tieu_de', 'Cổng thanh toán VNPAY test')

@push('styles')
    <style>
        .gateway-page { max-width: 1180px; margin: 0 auto; padding: 26px 16px 52px; }
        .gateway-top { display: flex; align-items: center; justify-content: space-between; gap: 18px; margin-bottom: 20px; }
        .gateway-back { color: var(--muted); text-decoration: none; font-weight: 800; }
        .gateway-shell { display: grid; grid-template-columns: 320px minmax(0, 1fr); gap: 28px; align-items: start; }
        .order-card, .gateway-card { background: #fff; border: 1px solid var(--line); border-radius: 8px; box-shadow: 0 14px 32px rgba(15, 23, 42, .08); overflow: hidden; }
        .order-card h2, .gateway-card h2 { margin: 0; padding: 18px 22px; background: var(--soft); border-bottom: 1px solid var(--line); font-size: 20px; }
        .order-body, .gateway-body { padding: 20px 22px; }
        .brand-row { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }
        .brand-mark { width: 56px; height: 56px; border-radius: 10px; display: grid; place-items: center; color: #fff; font-weight: 900; background: #1d4ed8; }
        .order-line { display: grid; grid-template-columns: 112px minmax(0, 1fr); gap: 12px; padding: 13px 0; border-bottom: 1px solid var(--line); }
        .order-line span { color: var(--muted); }
        .order-line strong { color: var(--ink); }
        .amount { font-size: 28px; color: var(--brand-red); font-weight: 900; }
        .countdown { margin-top: 16px; padding: 16px; border-radius: 8px; background: #fff1f5; color: var(--brand-red); text-align: center; font-weight: 800; }
        .gateway-title { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 18px; }
        .gateway-title h1 { margin: 0; font-size: 30px; color: var(--ink); }
        .test-badge { padding: 7px 12px; border-radius: 999px; background: #fef3c7; color: #92400e; font-weight: 900; font-size: 13px; }
        .method-list { display: grid; gap: 12px; margin-bottom: 22px; }
        .gateway-method { display: grid; grid-template-columns: 22px minmax(0, 1fr) 62px; align-items: center; gap: 14px; min-height: 76px; padding: 15px 18px; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer; transition: .2s ease; }
        .gateway-method:hover, .gateway-method:has(input:checked) { border-color: #1d4ed8; box-shadow: 0 12px 26px rgba(15, 23, 42, .08); }
        .gateway-method:has(input:checked) { background: var(--soft); }
        .gateway-method input { width: 18px; height: 18px; accent-color: #1d4ed8; }
        .gateway-method strong { display: block; color: var(--ink); font-size: 17px; }
        .gateway-method span { display: block; margin-top: 4px; color: var(--muted); }
        .method-icon { width: 58px; height: 42px; border-radius: 7px; border: 1px solid var(--line); display: grid; place-items: center; font-size: 12px; color: #1d4ed8; font-weight: 900; }
        .qr-panel { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 22px; align-items: center; padding: 20px; border-radius: 8px; background: #eff6ff; margin-bottom: 22px; }
        .fake-qr { width: 210px; aspect-ratio: 1; padding: 14px; background: #fff; border-radius: 8px; display: grid; grid-template-columns: repeat(11, 1fr); gap: 3px; box-shadow: inset 0 0 0 2px #fff; }
        .qr-cell { aspect-ratio: 1; border-radius: 2px; background: transparent; }
        .qr-cell.on { background: #111827; }
        .qr-copy strong { display: block; font-size: 20px; margin-bottom: 8px; color: var(--ink); }
        .qr-copy p { margin: 0 0 12px; color: var(--muted); line-height: 1.55; }
        .qr-code { display: inline-flex; padding: 8px 10px; border-radius: 7px; background: #fff; color: var(--ink); font-weight: 900; border: 1px dashed #cbd5e1; }
        .auth-box { margin: 0 0 22px; padding: 18px; border-radius: 8px; background: #f8fafc; border: 1px solid var(--line); }
        .auth-box label { display: block; margin-bottom: 8px; color: var(--ink); font-weight: 900; }
        .auth-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 12px; align-items: center; }
        .auth-row input { min-height: 46px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 14px; font-weight: 800; letter-spacing: 2px; }
        .auth-hint { margin: 8px 0 0; color: #64748b; line-height: 1.5; }
        .auth-error { margin: 8px 0 0; color: var(--brand-red); font-weight: 800; }
        .gateway-actions { display: flex; justify-content: flex-end; }
        .gateway-actions button { min-height: 48px; padding: 0 22px; border: 0; border-radius: 8px; background: #1d4ed8; color: #fff; font-weight: 900; cursor: pointer; }
        @media (max-width: 900px) {
            .gateway-shell, .qr-panel, .auth-row { grid-template-columns: 1fr; }
            .fake-qr { margin: 0 auto; }
        }
    </style>
@endpush

@section('noi_dung')
    @include('partials.booking-progress', ['step' => 2])
    @php
        /** @var string $qrPayload Dữ liệu QR mô phỏng được truyền từ DatVeController::congThanhToanTest(). */
        $firstTicket = $veList->first();
        $cells = collect(range(0, 120))->map(fn ($i) => hexdec(substr(md5($qrPayload . $i), 0, 1)) % 3 !== 0);
        $methods = [
            ['key' => 'vnpay_qr', 'title' => 'Ứng dụng thanh toán hỗ trợ VNPAYQR', 'desc' => 'Quét mã QR bằng ứng dụng ngân hàng hoặc ví điện tử.', 'icon' => 'QR'],
            ['key' => 'vnpay_atm', 'title' => 'Thẻ nội địa và tài khoản ngân hàng', 'desc' => 'Dùng thẻ test ngân hàng nội địa trong môi trường VNPAY.', 'icon' => 'BANK'],
            ['key' => 'vnpay_intl', 'title' => 'Thẻ thanh toán quốc tế', 'desc' => 'Visa, Mastercard, JCB, Amex test.', 'icon' => 'CARD'],
            ['key' => 'vnpay_app', 'title' => 'Ứng dụng VNPAY', 'desc' => 'Mô phỏng mở ứng dụng VNPAY.', 'icon' => 'APP'],
        ];
    @endphp

    <div class="gateway-page">
        <div class="gateway-top">
            <a class="gateway-back" href="{{ route('datve.thanhtoan', ['ids' => implode(',', $donThanhToan->ve_ids)]) }}">← Quay lại</a>
            <span class="test-badge">Môi trường test</span>
        </div>

        <div class="gateway-shell">
            <aside class="order-card">
                <h2>Thông tin đơn hàng</h2>
                <div class="order-body">
                    <div class="brand-row">
                        <div class="brand-mark">VNPAY</div>
                        <div>
                            <strong>CineViet</strong><br>
                            <span>VNPAY Sandbox</span>
                        </div>
                    </div>
                    <div class="order-line">
                        <span>Mã đơn</span>
                        <strong>{{ $maDonHang }}</strong>
                    </div>
                    <div class="order-line">
                        <span>Mô tả</span>
                        <strong>{{ $firstTicket?->suatChieu?->phim?->ten_phim }}</strong>
                    </div>
                    <div class="order-line">
                        <span>Ghế</span>
                        <strong>{{ $veList->pluck('ghe.ky_hieu_ghe')->join(', ') }}</strong>
                    </div>
                    <div class="order-line">
                        <span>Số tiền</span>
                        <strong class="amount">{{ number_format($tongTien, 0, ',', '.') }} đ</strong>
                    </div>
                    <div class="countdown">Đơn hàng sẽ hết hạn theo cấu hình VNPay</div>
                </div>
            </aside>

            <section class="gateway-card">
                <h2>VNPAY Sandbox</h2>
                <div class="gateway-body">
                    <div class="gateway-title">
                        <h1>Chọn phương thức thanh toán</h1>
                        <span class="test-badge">Test</span>
                    </div>

                    <form method="POST" action="{{ route('datve.payment.test.hoantat', $donThanhToan) }}">
                        @csrf
                        <div class="method-list">
                            @foreach ($methods as $method)
                                <label class="gateway-method">
                                    <input type="radio" name="payment_test_method" value="{{ $method['key'] }}" @checked(old('payment_test_method', $loop->first ? $method['key'] : '') === $method['key'])>
                                    <span>
                                        <strong>{{ $method['title'] }}</strong>
                                        <span>{{ $method['desc'] }}</span>
                                    </span>
                                    <span class="method-icon">{{ $method['icon'] }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="qr-panel">
                            <div class="fake-qr" aria-label="Mã QR test">
                                @foreach ($cells as $on)
                                    <span class="qr-cell @if ($on) on @endif"></span>
                                @endforeach
                            </div>
                            <div class="qr-copy">
                                <strong>Quét mã hoặc chọn phương thức bên trên</strong>
                                <p>Đây là bản mô phỏng để thử quy trình đặt vé. Mã bên cạnh không dùng để chuyển tiền; thao tác tại đây không trừ tiền thật.</p>
                                <span class="qr-code">{{ $qrPayload }}</span>
                            </div>
                        </div>

                        <div class="auth-box">
                            <label for="test_otp">Mã xác nhận thanh toán</label>
                            <div class="auth-row">
                                <input id="test_otp" name="test_otp" value="{{ old('test_otp') }}" placeholder="Nhập 123456" maxlength="12" autocomplete="one-time-code">
                                <span class="test-badge">OTP test</span>
                            </div>
                            <p class="auth-hint">Thẻ test VNPAY: 9704198526191432198, NGUYEN VAN A, 07/15. Mã OTP test: 123456.</p>
                            @error('test_otp')
                                <p class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="gateway-actions">
                            <button type="submit">Xác nhận thanh toán test</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
