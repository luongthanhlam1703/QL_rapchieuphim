@extends('layouts.staff')

@section('tieu_de', 'Phiếu đơn hàng')

@section('noi_dung')
    @php
        $veDauTien = $veList->first();
        $suat = $veDauTien?->suatChieu ?: $ve->suatChieu;
        $tongTien = (int) ($veDauTien->bill_tong_tien ?? $veList->sum('tong_tien'));
        $gheNgoi = $veDauTien->bill_ghe_ngoi ?: $veList->pluck('ghe.ky_hieu_ghe')->filter()->join(', ');
        $trangThai = match ($veDauTien->trang_thai ?? $ve->trang_thai) {
            'da_thanh_toan' => 'Đã thanh toán',
            'da_huy' => 'Đã hủy',
            default => 'Chờ thu ngân',
        };
    @endphp

    <style>
        .order-slip { max-width: 640px; margin-inline: auto; text-align: center; }
        .order-code { font-size: clamp(34px, 8vw, 58px); margin: 10px 0; letter-spacing: 2px; }
        .order-guide { font-size: 18px; color: #1d4ed8; font-weight: 700; }
        .qr-box { display: inline-flex; padding: 14px; border: 1px solid #d1d5db; background: #fff; }
        .order-lines { display: grid; gap: 8px; max-width: 440px; margin: 18px auto 0; text-align: left; }
        .order-lines div { display: flex; justify-content: space-between; gap: 18px; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px; }
        .slip-actions { max-width: 640px; margin: 12px auto; }
        .print-only { display: none; }
        @media print {
            body * { visibility: hidden; }
            .order-slip, .order-slip * { visibility: visible; }
            .order-slip { position: absolute; inset: 0 auto auto 0; width: 80mm; padding: 8mm; box-shadow: none; text-align: left; }
            .qr-box, .screen-only, .no-print { display: none !important; }
            .print-only { display: block; }
            .order-code { font-size: 28px; letter-spacing: 1px; }
            .order-lines { margin-top: 10px; }
        }
    </style>

    <div class="panel order-slip">
        <div class="screen-only">
            <h2>Phiếu thanh toán tại quầy</h2>
            <p class="order-guide">Đưa khách ra quầy Thu ngân và đọc mã đơn này</p>
            <div class="qr-box">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(190)->margin(1)->generate($maDon) !!}</div>
        </div>

        <h1 class="order-code">{{ $maDon }}</h1>
        <div class="print-only"><strong>Mã đơn thanh toán</strong></div>

        <div class="order-lines">
            <div><span>Phim</span><strong>{{ $suat?->phim?->ten_phim ?: $veDauTien->bill_ten_phim }}</strong></div>
            <div>
                <span>Suất</span>
                <strong>
                    {{ $veDauTien->bill_ngay_chieu?->format('d/m/Y') ?: ($suat ? \Carbon\Carbon::parse($suat->ngay_chieu)->format('d/m/Y') : '-') }}
                    {{ $veDauTien->bill_gio_chieu ? \Carbon\Carbon::parse($veDauTien->bill_gio_chieu)->format('H:i') : ($suat?->gio_bat_dau ? \Carbon\Carbon::parse($suat->gio_bat_dau)->format('H:i') : '') }}
                </strong>
            </div>
            <div><span>Phòng</span><strong>{{ $veDauTien->bill_phong_chieu ?: $suat?->phongChieu?->ten_phong }}</strong></div>
            <div><span>Ghế</span><strong>{{ $gheNgoi ?: '-' }}</strong></div>
            <div><span>Tổng tiền</span><strong>{{ number_format($tongTien, 0, ',', '.') }} VND</strong></div>
            <div><span>Trạng thái</span><strong>{{ $trangThai }}</strong></div>
        </div>
    </div>

    <div class="actions no-print slip-actions">
        @unless (request()->boolean('modal'))
            <a class="btn-primary" href="{{ route('staff.banve.index') }}">Bán đơn mới</a>
        @endunless
        <button type="button" onclick="window.print()">In phiếu</button>
        @unless (request()->boolean('modal'))
            <a href="{{ route('staff.banve.index', ['tab' => 'da_tao', 'trang_thai' => 'cho_thanh_toan']) }}">Đơn đã tạo</a>
        @endunless
    </div>
@endsection
