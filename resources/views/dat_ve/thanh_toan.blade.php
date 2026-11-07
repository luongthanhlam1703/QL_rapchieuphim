@extends('layouts.user')

@section('body_class', 'flow-page checkout-flow')

@section('tieu_de', 'Thanh toán')

@push('styles')
    <style>
        .checkout-page { max-width: 1180px; margin: 0 auto; padding: 24px 16px 48px; }
        .checkout-title { font-size: 34px; margin: 0 0 24px; color: var(--ink); }
        .checkout-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(360px, .9fr); gap: 24px; align-items: start; }
        .checkout-card { background: #fff; border: 1px solid var(--line); border-radius: 8px; box-shadow: 0 12px 28px rgba(15, 23, 42, .06); overflow: hidden; }
        .checkout-card h2 { margin: 0; padding: 18px 22px; background: #fafafa; border-bottom: 1px solid var(--line); font-size: 20px; font-weight: 700; color: var(--ink); }
        .checkout-body { padding: 18px 22px; }
        .service-table { width: 100%; border-collapse: collapse; }
        .service-table th, .service-table td { padding: 12px 8px; border-bottom: 1px solid var(--line); vertical-align: middle; text-align: left; }
        .service-name { display: flex; align-items: center; gap: 12px; }
        .service-thumb { width: 54px; height: 54px; border-radius: 8px; background: linear-gradient(135deg, #ffd36d, #e64b3c); color: #fff; display: grid; place-items: center; font-weight: 900; font-size: 13px; }
        .qty-pill { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; border-radius: 8px; border: 1px solid #d5dbe5; background: #fff; font-weight: 800; }
        .pay-method { display: grid; grid-template-columns: 22px 82px minmax(0, 1fr); align-items: center; gap: 14px; min-height: 74px; border: 1px solid var(--brand-red); border-radius: 8px; padding: 14px 16px; background: #fff8f8; }
        .pay-method input { width: 18px; height: 18px; accent-color: var(--brand-red); }
        .pay-logo { width: 82px; height: 42px; border-radius: 6px; display: grid; place-items: center; background: #fff; color: #1d4ed8; font-weight: 900; border: 1px solid #e5e7eb; font-size: 13px; }
        .pay-copy strong { display: block; color: var(--ink); }
        .pay-copy span { display: block; margin-top: 4px; color: var(--muted); font-size: 14px; }
        .guest-card { margin-top: 24px; }
        .guest-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .guest-field.full { grid-column: 1 / -1; }
        .guest-field label { display: block; margin-bottom: 7px; color: var(--ink); font-weight: 900; }
        .guest-field input { width: 100%; min-height: 46px; border: 1px solid var(--line); border-radius: 7px; padding: 0 13px; font-weight: 700; }
        .guest-field input:focus { outline: 0; border-color: var(--brand-red); box-shadow: 0 0 0 3px rgba(207, 47, 65, .12); }
        .guest-hint { margin: 12px 0 0; color: var(--muted); font-weight: 700; line-height: 1.45; }
        .ticket-info { margin-top: 24px; }
        .info-row { display: grid; grid-template-columns: 160px minmax(0, 1fr); gap: 16px; padding: 14px 8px; border-bottom: 1px solid var(--line); }
        .seat-badge { display: inline-flex; align-items: center; justify-content: center; min-height: 34px; padding: 6px 12px; border-radius: 8px; background: #4ac34f; color: #fff; font-weight: 900; }
        .total-money { color: var(--brand-red); font-size: 22px; font-weight: 900; }
        .discount-card { margin-top: 24px; }
        .discount-form { display: flex; gap: 10px; align-items: start; }
        .discount-input-wrap { position: relative; flex: 1; }
        .discount-form input { flex: 1; min-height: 44px; text-transform: uppercase; }
        .discount-form .btn { min-height: 44px; padding: 0 16px; font-weight: 800; }
        .discount-suggestions { position: absolute; left: 0; right: 0; top: calc(100% + 8px); z-index: 6; display: none; padding: 8px; border: 1px solid var(--line); border-radius: 8px; background: #fff; box-shadow: 0 18px 36px rgba(65, 89, 132, .16); }
        .discount-input-wrap:focus-within .discount-suggestions, .discount-input-wrap:hover .discount-suggestions { display: grid; gap: 7px; }
        .discount-suggestion { width: 100%; border: 1px solid var(--line); border-radius: 7px; background: var(--soft); padding: 10px; text-align: left; cursor: pointer; }
        .discount-suggestion:hover { border-color: var(--brand-red); background: #fff8f8; }
        .discount-code { display: block; color: var(--ink); font-weight: 900; }
        .discount-desc { display: block; margin-top: 4px; color: var(--muted); font-size: 13px; font-weight: 700; line-height: 1.35; }
        .discount-card .checkout-body { position: relative; }
        .discount-card .discount-suggestions { position: static; margin-top: 10px; }
        .discount-card .checkout-body:focus-within > .discount-suggestions,
        .discount-card .discount-suggestions:hover { display: grid; gap: 7px; }
        .discount-note { margin: 10px 0 0; color: #047857; font-weight: 800; }
        .discount-error { margin: 10px 0 0; color: #b91c1c; font-weight: 800; }
        .money-muted { color: var(--muted); font-weight: 800; }
        .discount-money { color: #047857; font-weight: 900; }
        .checkout-actions { margin-top: 24px; display: flex; justify-content: flex-end; }
        .checkout-actions .btn-primary { min-height: 48px; padding: 0 24px; background: var(--brand-red); border-color: var(--brand-red); color: #fff; font-weight: 900; border-radius: 8px; }
        @media (max-width: 900px) {
            .checkout-grid { grid-template-columns: 1fr; }
            .info-row { grid-template-columns: 1fr; }
            .guest-grid { grid-template-columns: 1fr; }
        }
    </style>
@endpush

@section('noi_dung')
    @include('partials.booking-progress', ['step' => 2])
    @php
        $comboList = $veList->flatMap(fn ($ve) => $ve->veCombos);
        $gheText = $veList->pluck('ghe.ky_hieu_ghe')->join(', ');
        $tienVe = $veList->sum(fn ($ve) => $ve->tong_tien - $ve->veCombos->sum(fn ($vc) => $vc->don_gia * $vc->so_luong));
    @endphp

    <div class="checkout-page">
        <h1 class="checkout-title">Thanh toán</h1>
        @if ($veList->where('nguon_dat', 'online')->whereNotNull('giu_den')->isNotEmpty())
            <div class="hold-notice" data-hold-until="{{ $veList->where('nguon_dat', 'online')->whereNotNull('giu_den')->min('giu_den')->toIso8601String() }}" role="status">
                <span>Thời gian giữ ghế còn lại</span><strong data-hold-clock>Đang cập nhật…</strong>
                <small>Hoàn tất thanh toán trước khi hết thời gian để giữ chỗ của bạn.</small>
            </div>
        @endif

        <form id="checkout-payment-form" method="POST" action="{{ route('datve.thanhtoan.xacnhan') }}">
            @csrf
            <input type="hidden" name="ids" value="{{ $veList->pluck('id')->implode(',') }}">
            <input type="hidden" name="payment_method" value="vnpay">
            <input type="hidden" name="ma_giam_gia" value="{{ $ketQuaGiamGia['loi'] ? '' : $maGiamGia }}">
        </form>

            <div class="checkout-grid">
                <section class="checkout-card">
                    <h2>Dịch vụ đã đặt</h2>
                    <div class="checkout-body">
                        <table class="service-table">
                            <tr>
                                <th>Tên dịch vụ</th>
                                <th>Số lượng</th>
                                <th>Giá tiền</th>
                            </tr>
                            <tr>
                                <td>
                                    <div class="service-name">
                                        <div class="service-thumb">VE</div>
                                        <div>Vé xem phim</div>
                                    </div>
                                </td>
                                <td><span class="qty-pill">{{ $veList->count() }}</span></td>
                                <td>{{ number_format($tienVe, 0, ',', '.') }} đ</td>
                            </tr>
                            @foreach ($comboList as $combo)
                                <tr>
                                    <td>
                                        <div class="service-name">
                                            <div class="service-thumb">CB</div>
                                            <div>{{ $combo->comboDichVu->ten_combo }}</div>
                                        </div>
                                    </td>
                                    <td><span class="qty-pill">{{ $combo->so_luong }}</span></td>
                                    <td>{{ number_format($combo->don_gia * $combo->so_luong, 0, ',', '.') }} đ</td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                </section>

                <section class="checkout-card">
                    <h2>Phương thức thanh toán</h2>
                    <div class="checkout-body">
                        <label class="pay-method">
                            <input type="radio" checked disabled>
                            <span class="pay-logo">VNPAY</span>
                            <span class="pay-copy">
                                <strong>Thanh toán VNPAY</strong>
                                <span>QR, thẻ ATM nội địa, thẻ quốc tế qua môi trường sandbox.</span>
                            </span>
                        </label>
                    </div>
                </section>
            </div>

            @guest
                <section class="checkout-card guest-card">
                    <h2>Thông tin nhận vé</h2>
                    <div class="checkout-body">
                        <div class="guest-grid">
                            <div class="guest-field full">
                                <label for="khach_ten">Họ và tên</label>
                                <input id="khach_ten" form="checkout-payment-form" type="text" name="khach_ten" value="{{ old('khach_ten', $veList->first()->khach_ten) }}" placeholder="Nhập tên khách nhận vé" required>
                            </div>
                            <div class="guest-field">
                                <label for="khach_so_dien_thoai">Số điện thoại</label>
                                <input id="khach_so_dien_thoai" form="checkout-payment-form" type="text" name="khach_so_dien_thoai" value="{{ old('khach_so_dien_thoai', $veList->first()->khach_so_dien_thoai) }}" placeholder="VD: 0901234567" required>
                            </div>
                            <div class="guest-field">
                                <label for="khach_email">Email nhận vé</label>
                                <input id="khach_email" form="checkout-payment-form" type="email" name="khach_email" value="{{ old('khach_email', $veList->first()->khach_email) }}" placeholder="email@example.com" required>
                            </div>
                        </div>
                        <p class="guest-hint">Bạn đang mua với tư cách khách vãng lai, không dùng tài khoản. Có thể áp dụng mã dành cho khách vãng lai hoặc tất cả khách hàng; đơn này không tích điểm thành viên.</p>
                    </div>
                </section>
            @endguest

            <section class="checkout-card discount-card">
                <h2>Mã giảm giá</h2>
                <div class="checkout-body">
                    <form class="discount-form discount-form-has-suggestions" method="GET" action="{{ route('datve.thanhtoan') }}">
                        <input type="hidden" name="ids" value="{{ $veList->pluck('id')->implode(',') }}">
                        <input type="text" name="ma_giam_gia" value="{{ $maGiamGia }}" aria-label="Mã giảm giá" placeholder="Nhập mã giảm giá">
                        <button class="btn" type="submit">Áp dụng</button>
                    </form>
                    <div class="discount-suggestions">
                        @forelse ($maGiamGiaKhaDung as $ma)
                            <button class="discount-suggestion" type="button" data-code="{{ $ma->ma_giam_gia }}">
                                <span class="discount-code">{{ $ma->ma_giam_gia }}</span>
                                <span class="discount-desc">
                                    {{ $ma->loai_giam === 'phan_tram' ? 'Giảm ' . $ma->gia_tri_giam . '%' : 'Giảm ' . number_format($ma->gia_tri_giam, 0, ',', '.') . ' đ' }}
                                    @if ($ma->giam_toi_da)
                                        , tối đa {{ number_format($ma->giam_toi_da, 0, ',', '.') }} đ
                                    @endif
                                    · đơn từ {{ number_format($ma->don_hang_toi_thieu, 0, ',', '.') }} đ
                                </span>
                            </button>
                        @empty
                            <div class="discount-desc" style="padding:8px">Không có mã khả dụng cho đơn này.</div>
                        @endforelse
                    </div>
                    @if ($ketQuaGiamGia['loi'])
                        <p class="discount-error">{{ $ketQuaGiamGia['loi'] }}</p>
                    @elseif ($ketQuaGiamGia['voucher']['tien_giam'] > 0)
                        <p class="discount-note">
                            Đã áp dụng {{ $ketQuaGiamGia['ma'] }}: giảm {{ number_format($ketQuaGiamGia['voucher']['tien_giam'], 0, ',', '.') }} đ.
                        </p>
                    @else
                        <p class="muted" style="margin:10px 0 0">Có thể nhập mã giảm giá nếu đơn hàng đủ điều kiện.</p>
                    @endif
                </div>
            </section>

            <section class="checkout-card ticket-info">
                <h2>Thông tin vé</h2>
                <div class="checkout-body">
                    <div class="info-row">
                        <strong>Mã đơn:</strong>
                        <span>{{ $maDonHang }}</span>
                    </div>
                    <div class="info-row">
                        <strong>Phim:</strong>
                        <span>{{ $veList->first()->suatChieu->phim->ten_phim }}</span>
                    </div>
                    <div class="info-row">
                        <strong>Ghế đã chọn:</strong>
                        <span><span class="seat-badge">{{ $gheText }}</span></span>
                    </div>
                    <div class="info-row">
                        <strong>Rạp / phòng:</strong>
                        <span>{{ $veList->first()->suatChieu->phongChieu->chiNhanh->ten_chi_nhanh }} · {{ $veList->first()->suatChieu->phongChieu->ten_phong }}</span>
                    </div>
                    <div class="info-row">
                        <strong>Ngày / giờ chiếu:</strong>
                        <span>{{ \Carbon\Carbon::parse($veList->first()->suatChieu->ngay_chieu)->format('d/m/Y') }} · {{ \Carbon\Carbon::parse($veList->first()->suatChieu->gio_bat_dau)->format('H:i') }}</span>
                    </div>
                    <div class="info-row">
                        <strong>Tạm tính:</strong>
                        <span class="money-muted">{{ number_format($tongTienGoc, 0, ',', '.') }} đ</span>
                    </div>
                    @if ($ketQuaGiamGia['dau_thang']['tien_giam'] > 0)
                        <div class="info-row">
                            <strong>Giảm giá hạng {{ $ketQuaGiamGia['dau_thang']['ten_hang'] }} (đơn đầu tháng):</strong>
                            <span class="discount-money">-{{ number_format($ketQuaGiamGia['dau_thang']['tien_giam'], 0, ',', '.') }} đ</span>
                        </div>
                    @endif
                    @if ($ketQuaGiamGia['voucher']['tien_giam'] > 0)
                        <div class="info-row">
                            <strong>Mã giảm giá {{ $ketQuaGiamGia['voucher']['ma'] }}:</strong>
                            <span class="discount-money">-{{ number_format($ketQuaGiamGia['voucher']['tien_giam'], 0, ',', '.') }} đ</span>
                        </div>
                    @endif
                    @if ($ketQuaGiamGia['tien_giam'] === 0)
                        <div class="info-row">
                            <strong>Giảm giá:</strong>
                            <span class="discount-money">0 đ</span>
                        </div>
                    @endif
                    <div class="info-row">
                        <strong>Tổng tiền:</strong>
                        <span class="total-money">{{ number_format($tongTien, 0, ',', '.') }} đ</span>
                    </div>
                </div>
            </section>

            <div class="checkout-actions">
                <button class="btn btn-primary" type="submit" form="checkout-payment-form">Xác nhận thanh toán</button>
            </div>
    </div>

    <script>
        document.querySelectorAll('.discount-suggestion[data-code]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.querySelector('.discount-form input[name="ma_giam_gia"]');
                if (input) {
                    input.value = button.dataset.code || '';
                    input.focus();
                }
            });
        });
    </script>
@endsection
