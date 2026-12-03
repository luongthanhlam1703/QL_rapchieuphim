@extends('layouts.user')

@section('body_class', 'account-page account-ledger')

@section('tieu_de', 'Vé của tôi')



@section('noi_dung')
@include('partials.ledger-icons')
    <div class="profile-content ledger-content">
        <div class="wallet-heading">
            <h2>Vé của tôi</h2>
            <nav class="ledger-filters" aria-label="Lọc vé theo trạng thái">
                @foreach (['' => 'Tất cả', 'da_thanh_toan' => 'Đã thanh toán', 'cho_thanh_toan' => 'Chờ thanh toán', 'da_huy' => 'Đã hủy', 'hoan_tien' => 'Hoàn tiền'] as $value => $label)
                    <a class="{{ $trangThai === $value ? 'active' : '' }}" href="{{ route('datve.danhsachve', $value ? ['trang_thai' => $value] : []) }}" @if ($trangThai === $value) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <span class="ledger-count">{{ $tongSoVe }} vé đã đặt</span>
        </div>

        <div class="wallet-list">
            @forelse ($veList as $ve)
                @php
                    $phieuHoan = $ve->phieuHoanTienNhom ?? $ve->phieuHoanTien;
                    $hoanTien = $trangThai === 'hoan_tien' && ! $phieuHoan ? $ve->hoanTien : null;
                    $status = $hoanTien ? ['Đã hoàn tiền', 'refunded', '✓'] : ([
                        'da_thanh_toan' => ['Đã thanh toán', 'paid', '✓'],
                        'cho_thanh_toan' => ['Chờ thanh toán', 'pending', '◷'],
                        'da_huy' => ['Đã hủy', 'cancelled', '⊘'],
                    ][$ve->trang_thai] ?? ['Đã hủy', 'cancelled', '⊘']);
                    $tenPhim = $ve->bill_ten_phim ?: $ve->suatChieu?->phim?->ten_phim ?: 'Thông tin phim đang cập nhật';
                    $ngayChieu = $ve->bill_ngay_chieu ?: $ve->suatChieu?->ngay_chieu;
                    $gioChieu = $ve->bill_gio_chieu ?: $ve->suatChieu?->gio_bat_dau;
                    $maVe = $ve->ma_dat_ve ?: $ve->ma_ve;
                    $gheNgoi = $ve->nguon_dat === 'online' && $ve->ma_dat_ve
                        ? ($ve->bill_ghe_ngoi ?: $ve->ghe?->ky_hieu_ghe)
                        : ($ve->ghe?->ky_hieu_ghe ?: $ve->bill_ghe_ngoi);
                    $chiTietUrl = route('datve.chitietve', $ve);
                @endphp
                <article class="wallet-ticket is-{{ $status[1] }}">
                    <a class="wallet-poster" href="{{ $chiTietUrl }}" aria-label="Xem vé {{ $tenPhim }}">
                        @if ($ve->suatChieu?->phim?->poster)
                            <img src="{{ $ve->suatChieu->phim->poster }}" alt="Poster {{ $tenPhim }}" loading="lazy">
                        @else
                            <svg class="ledger-icon" aria-hidden="true"><use href="#ledger-film"/></svg>
                        @endif
                    </a>
                    <div class="wallet-film">
                        <span class="ledger-status is-{{ $status[1] }}"><span aria-hidden="true">{{ $status[2] }}</span> {{ $status[0] }}</span>
                        <h3><a href="{{ $chiTietUrl }}">{{ $tenPhim }}</a></h3>
                        <p class="wallet-code">{{ $maVe }}</p>
                        @if ($ve->trang_thai === 'da_thanh_toan' && $ve->huy_cho_xac_nhan_den)
                            <p class="wallet-code" data-ticket-cancel-status-url="{{ route('datve.trangthaihuy', $ve) }}">
                                Đang chờ hủy (còn <span data-ticket-cancel-seconds="{{ $ve->giayChoHuyConLai() }}">{{ gmdate('i:s', $ve->giayChoHuyConLai()) }}</span>)
                            </p>
                        @elseif ($phieuHoan)
                            <p class="wallet-code">Hoàn tiền · {{ $phieuHoan->tenTrangThai() }} · {{ number_format($phieuHoan->so_tien_hoan, 0, ',', '.') }} đ</p>
                            @if ($phieuHoan->ghi_chu_xu_ly)<p class="wallet-code">Lý do từ chối: {{ $phieuHoan->ghi_chu_xu_ly }}</p>@endif
                        @endif
                    </div>
                    <div class="wallet-meta">
                        <p><svg class="ledger-icon" aria-hidden="true"><use href="#ledger-calendar"/></svg><strong>{{ $ngayChieu ? \Carbon\Carbon::parse($ngayChieu)->format('d/m/Y') : 'Đang cập nhật' }}{{ $gioChieu ? ' · ' . \Carbon\Carbon::parse($gioChieu)->format('H:i') : '' }}</strong></p>
                        <p><svg class="ledger-icon" aria-hidden="true"><use href="#ledger-pin"/></svg><span>{{ $ve->bill_ten_rap ?: $ve->suatChieu?->phongChieu?->chiNhanh?->ten_chi_nhanh }} · Ghế {{ $gheNgoi }}</span></p>
                    </div>
                    <div class="wallet-action">
                        @if ($hoanTien)
                            <span class="wallet-code">Đã hoàn {{ number_format($hoanTien->so_tien, 0, ',', '.') }} đ</span>
                            <a class="btn btn-primary" href="{{ $chiTietUrl }}">Xem chi tiết</a>
                        @elseif ($ve->trang_thai === 'da_thanh_toan')
                            <a class="wallet-qr" href="{{ $chiTietUrl }}" aria-label="Mở chi tiết vé {{ $maVe }}">
                                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(84)->margin(4)->generate($maVe) !!}
                                <span>{{ $ve->da_soat_ve ? 'Đã soát vé' : 'Mở vé của bạn' }}</span>
                            </a>
                        @else
                            @if ($ve->trang_thai === 'cho_thanh_toan')
                                <a class="btn btn-primary" href="{{ route('datve.thanhtoan', ['ids' => $veChoThanhToanTheoDon->get($maVe, $ve->id)]) }}">Thanh toán đơn</a>
                            @endif
                            <a class="{{ $ve->trang_thai === 'cho_thanh_toan' ? 'wallet-detail-link' : 'btn btn-primary' }}" href="{{ $chiTietUrl }}">Xem chi tiết</a>
                        @endif
                    </div>
                </article>
            @empty
                <section class="ledger-empty">
                    <svg class="ledger-icon" aria-hidden="true"><use href="#ledger-ticket"/></svg>
                    @if ($trangThai === 'hoan_tien')
                        <h3>Chưa có vé được hoàn tiền.</h3>
                    @else
                        <h3>{{ $trangThai !== '' ? 'Không có vé ở trạng thái này' : 'Bạn chưa đặt vé nào.' }}</h3>
                        <p>Những buổi xem phim tiếp theo đang chờ bạn tại CineViet.</p>
                        <a class="btn btn-primary" href="{{ route('phim.danh_sach') }}">Khám phá phim</a>
                    @endif
                </section>
            @endforelse
        </div>
        {{ $veList->links('partials.ledger-pagination', ['itemLabel' => 'vé']) }}
    </div>
@endsection
