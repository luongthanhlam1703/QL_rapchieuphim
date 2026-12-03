@extends('layouts.user')
@section('tieu_de', 'Chi tiết đơn bao phòng')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bao-phong.css') }}">
@endpush
@section('noi_dung')
    @php
        $lenh = $don->thanhToans->firstWhere('da_thu_luc', null);
        $duocThu = app(\App\Services\DatBaoPhongService::class)->duocThu($don);
        $bienLais = $don->thanhToans->whereNotNull('da_thu_luc');
    @endphp
    <div class="bao-phong">
        <section class="panel">
            <h1>Đơn bao phòng {{ $don->ma_don }}</h1>
            <p><strong>{{ $don->trangThaiHienThi() }}</strong></p>
            <dl class="bao-phong-grid">
                <div><dt>Rạp</dt><dd>{{ $don->chiNhanh->ten_chi_nhanh }}</dd></div>
                <div><dt>Người đại diện</dt><dd>{{ $don->nguoi_lien_he }}</dd></div>
                <div><dt>Số khách dự kiến</dt><dd>{{ $don->so_khach }}</dd></div>
                <div><dt>Khung giờ {{ $don->bat_dau ? 'được đề xuất' : 'mong muốn' }}</dt><dd>{{ ($don->bat_dau ?? $don->mong_muon_bat_dau)->format('d/m/Y H:i') }}–{{ ($don->ket_thuc ?? $don->mong_muon_ket_thuc)->format('H:i') }}</dd></div>
                @if ($don->phongChieu)
                    <div><dt>Phòng chiếu</dt><dd>{{ $don->phongChieu->ten_phong }}</dd></div>
                @endif
                @if ($don->trang_thai === 'cho_thanh_toan')
                    <div><dt>Hạn giữ phòng</dt><dd>{{ $don->han_thanh_toan->format('d/m/Y H:i') }}</dd></div>
                @endif
            </dl>
            @if ($don->phan_hoi)
                <p><strong>Phản hồi từ rạp</strong><br>{{ $don->phan_hoi }}</p>
            @endif
            @if (! $don->user_id)
                <p aria-label="Hướng dẫn lưu đơn">Lưu đường dẫn riêng của đơn hoặc mở lại từ email đã điền.</p>
            @endif
        </section>

        @if ($don->tong_tien)
            <section class="panel">
                <h2>Thanh toán</h2>
                <dl class="bao-phong-grid">
                    <div><dt>Tổng tiền</dt><dd>{{ number_format($don->tong_tien, 0, ',', '.') }} đ</dd></div>
                    <div><dt>Đã thanh toán</dt><dd>{{ number_format($don->da_thu, 0, ',', '.') }} đ</dd></div>
                    @if ($don->trang_thai === 'da_huy')
                        <div><dt>Đã hoàn</dt><dd>{{ number_format($don->da_hoan, 0, ',', '.') }} đ @if ($don->ma_hoan_tien) · Chứng từ {{ $don->ma_hoan_tien }} @endif</dd></div>
                    @else
                        <div><dt>Còn phải trả</dt><dd>{{ number_format($don->tong_tien - $don->da_thu, 0, ',', '.') }} đ</dd></div>
                    @endif
                </dl>
                @if ($lenh && ! in_array($don->trang_thai, ['da_huy', 'tu_choi'], true))
                    <p>{{ $lenh->tenKhoanThu() }} cần thanh toán <strong>{{ number_format($lenh->so_tien, 0, ',', '.') }} đ</strong>.</p>
                @endif
                @if ($lenh?->can_doi_soat_luc || ($lenh?->ma_online && $lenh->online_het_han->isPast()))
                    <p>Giao dịch đang chờ đối soát. Vui lòng liên hệ rạp trước khi thanh toán lại.</p>
                @elseif ($don->trang_thai === 'cho_thanh_toan' && ! $don->chap_nhan_luc && $don->han_thanh_toan->isFuture())
                    <form action="{{ $don->urlKhach('baophong.chapnhan') }}" method="POST">
                        @csrf
                        <div class="actions"><button type="submit">Đồng ý báo giá</button></div>
                    </form>
                @elseif ($lenh && $duocThu)
                    @if (app(\App\Services\PaymentGatewayService::class)->vnpayBaoPhongSanSang())
                        <form action="{{ $don->urlKhach('baophong.payment.start') }}" method="POST">
                            @csrf
                            <div class="actions"><button type="submit">{{ $lenh->ma_online ? 'Mở lại lệnh VNPAY' : 'Thanh toán qua VNPAY' }}</button></div>
                        </form>
                    @endif
                    @unless ($lenh->ma_online)
                        <details>
                            <summary>Thanh toán tại quầy</summary>
                            <p>Đưa mã sau cho thu ngân để mở khoản cần thanh toán.</p>
                            <div class="qr" role="img" aria-label="QR thanh toán tại quầy {{ $don->ma_don }}">
                                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(144)->margin(4)->generate($don->ma_don) !!}
                            </div>
                            <p><strong>{{ $don->ma_don }}</strong></p>
                        </details>
                    @endunless
                    @if ($lenh->loai === 'con_lai')
                        <p>Thanh toán phần còn lại trước {{ $don->bat_dau->format('d/m/Y H:i') }} để nhận QR đón đoàn.</p>
                    @endif
                @endif
            </section>
        @endif

        @if ($don->ma_vao_rap && ! $don->don_doan_luc && $don->ket_thuc->isFuture())
            <section class="panel">
                <h2>Mã QR đón đoàn</h2>
                <p>Người đại diện đến thẳng điểm đón tại {{ $don->phongChieu->ten_phong }} và đưa mã này cho nhân viên soát vé. Mã có hiệu lực từ {{ $don->bat_dau->copy()->subHour()->format('d/m/Y H:i') }}.</p>
                <div class="qr" role="img" aria-label="QR đón đoàn {{ $don->ma_don }}">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(192)->margin(4)->generate($don->ma_vao_rap) !!}
                </div>
                <p><code>{{ $don->ma_vao_rap }}</code></p>
            </section>
        @elseif ($don->don_doan_luc)
            <section class="panel"><h2>Đã đón đoàn</h2><p>{{ $don->don_doan_luc->format('d/m/Y H:i:s') }}</p></section>
        @endif

        @if ($bienLais->isNotEmpty())
            <section class="panel bao-phong-bien-lai">
                <h2>Biên lai thanh toán</h2>
                @foreach ($bienLais as $bienLai)
                    <article class="thu">
                        <h3>{{ $bienLai->tenKhoanThu() }} · {{ number_format($bienLai->so_tien, 0, ',', '.') }} đ</h3>
                        <p>{{ $don->chiNhanh->ten_chi_nhanh }} · {{ $don->nguoi_lien_he }}</p>
                        <p>Mã biên lai {{ $don->ma_don }}-{{ $bienLai->id }} · {{ $bienLai->da_thu_luc->format('d/m/Y H:i') }}</p>
                        <p>{{ ['vnpay' => 'VNPAY', 'tien_mat' => 'Tiền mặt', 'chuyen_khoan' => 'Chuyển khoản'][$bienLai->phuong_thuc] }}</p>
                    </article>
                @endforeach
                <div class="actions"><button type="button" onclick="window.print()">In biên lai</button></div>
            </section>
        @endif
    </div>
@endsection
