@extends('layouts.staff')

@section('tieu_de', 'In vé đã thanh toán')

@section('noi_dung')
    <style>
        .ticket-actions { display: flex; gap: 8px; margin-bottom: 16px; }
        .printed-ticket { width: min(100%, 380px); margin: 0 auto 18px; text-align: center; }
        .printed-ticket h2 { font-size: 20px; margin: 6px 0; }
        .printed-ticket .ticket-code { font-size: 20px; font-weight: 700; overflow-wrap: anywhere; }
        .printed-ticket .qr-box { display: inline-flex; padding: 10px; border: 1px solid #d1d5db; background: white; }
        .printed-ticket table { table-layout: fixed; }
        .printed-ticket th { width: 38%; }
        .printed-ticket td { overflow-wrap: anywhere; }
        @media print {
            body { background: white; }
            .topbar, .ticket-actions, .notice, .error { display: none !important; }
            .page { max-width: none; margin: 0; padding: 0; }
            .printed-ticket { width: 80mm; margin: 0; padding: 5mm; border: 0; box-shadow: none; border-radius: 0; break-after: page; page-break-after: always; }
            .printed-ticket:last-of-type { break-after: auto; page-break-after: auto; }
        }
    </style>
    <div class="ticket-actions">
        <button class="btn-primary" type="button" onclick="window.print()">In vé</button>
        <a href="{{ route('staff.thungan.chitiet', $veList->first()) }}">Xem đơn</a>
        <a href="{{ route('staff.thungan.index', ['tab' => 'hoan_tat']) }}">Đơn đã hoàn tất</a>
    </div>

    @foreach ($veList as $ve)
        <article class="panel printed-ticket">
            <h2>Vé xem phim</h2>
            <p class="muted">Đã thanh toán</p>
            <div class="qr-box">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(180)->margin(1)->generate($ve->ma_ve) !!}</div>
            <p class="ticket-code">{{ $ve->ma_ve }}</p>
            <table>
                <tr><th>Phim</th><td>{{ $ve->bill_ten_phim ?: $ve->suatChieu?->phim?->ten_phim }}</td></tr>
                <tr><th>Rạp</th><td>{{ $ve->bill_ten_rap ?: $ve->suatChieu?->phongChieu?->chiNhanh?->ten_chi_nhanh }}</td></tr>
                <tr><th>Địa chỉ</th><td>{{ $ve->bill_dia_chi_rap ?: $ve->suatChieu?->phongChieu?->chiNhanh?->dia_chi }}</td></tr>
                <tr><th>Ngày chiếu</th><td>{{ $ve->bill_ngay_chieu?->format('d/m/Y') ?: ($ve->suatChieu ? \Carbon\Carbon::parse($ve->suatChieu->ngay_chieu)->format('d/m/Y') : '-') }}</td></tr>
                <tr><th>Giờ chiếu</th><td>{{ $ve->bill_gio_chieu ?: $ve->suatChieu?->gio_bat_dau }}</td></tr>
                <tr><th>Phòng</th><td>{{ $ve->bill_phong_chieu ?: $ve->suatChieu?->phongChieu?->ten_phong }}</td></tr>
                <tr><th>Ghế</th><td><strong>{{ $ve->ghe?->ky_hieu_ghe }}</strong></td></tr>
                <tr><th>Thành tiền</th><td>{{ number_format($ve->tong_tien, 0, ',', '.') }} VND</td></tr>
            </table>
        </article>
    @endforeach

    @if (request()->boolean('auto'))
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
@endsection
