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

    @include('staff.thu_ngan._ve_in', ['veIn' => $veList])

    @if (request()->boolean('auto'))
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
@endsection
