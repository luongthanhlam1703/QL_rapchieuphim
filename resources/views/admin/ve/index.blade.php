@extends('layouts.admin')

@section('title', 'Quản lý vé')
@section('page_title', 'Quản lý vé toàn hệ thống')

@push('styles')
<style>
    .ticket-admin { max-width: 1280px; margin: 0 auto; }
    .filter-panel { display: grid; grid-template-columns: 2fr repeat(5, minmax(130px, 1fr)); gap: 10px; margin-bottom: 18px; }
    .filter-panel input, .filter-panel select { width: 100%; min-height: 40px; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; font: inherit; }
    .filter-actions { grid-column: 1 / -1; display: flex; justify-content: flex-end; gap: 8px; }
    .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 8px 14px; border: 0; border-radius: 6px; background: #e5e7eb; color: #111827; font-weight: 800; text-decoration: none; cursor: pointer; }
    .btn-primary { background: #f5b301; } .btn-dark { background: #374151; color: #fff; }
    .ticket-table { width: 100%; border-collapse: collapse; background: #fff; font-size: 14px; }
    .ticket-table th, .ticket-table td { padding: 11px 9px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: middle; }
    .ticket-table th { color: #374151; font-size: 12px; text-transform: uppercase; }
    .pill { display: inline-flex; padding: 5px 8px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: 12px; font-weight: 800; }
    .pill.paid { background: #dcfce7; color: #166534; } .pill.cancelled { background: #fee2e2; color: #991b1b; } .muted { color: #64748b; font-size: 12px; }
    @media (max-width: 1000px) { .filter-panel { grid-template-columns: repeat(2, 1fr); } .ticket-table { display: block; overflow-x: auto; } }
</style>
@endpush

@section('content')
<section class="ticket-admin">
    <form class="filter-panel" method="GET" action="{{ route('admin.ve.index') }}">
        <input name="q" value="{{ request('q') }}" placeholder="Mã vé, mã đặt vé, tên, email hoặc SĐT">
        <select name="trang_thai"><option value="">Tất cả trạng thái</option><option value="cho_thanh_toan" @selected(request('trang_thai') === 'cho_thanh_toan')>Chờ thanh toán</option><option value="da_thanh_toan" @selected(request('trang_thai') === 'da_thanh_toan')>Đã thanh toán</option><option value="da_huy" @selected(request('trang_thai') === 'da_huy')>Đã hủy</option></select>
        <select name="nguon_dat"><option value="">Tất cả nguồn</option><option value="online" @selected(request('nguon_dat') === 'online')>Online</option><option value="truc_tiep" @selected(request('nguon_dat') === 'truc_tiep')>Tại quầy</option></select>
        <select name="chi_nhanh_id"><option value="">Tất cả chi nhánh</option>@foreach ($chiNhanhs as $chiNhanh)<option value="{{ $chiNhanh->id }}" @selected((string) request('chi_nhanh_id') === (string) $chiNhanh->id)>{{ $chiNhanh->ten_chi_nhanh }}</option>@endforeach</select>
        <input type="date" name="tu_ngay" value="{{ request('tu_ngay') }}" aria-label="Từ ngày">
        <input type="date" name="den_ngay" value="{{ request('den_ngay') }}" aria-label="Đến ngày">
        <div class="filter-actions"><a class="btn" href="{{ route('admin.ve.index') }}">Làm mới</a><button class="btn btn-dark" type="submit">Lọc vé</button></div>
    </form>

    <table class="ticket-table">
        <thead><tr><th>Mã vé</th><th>Khách hàng</th><th>Phim / Suất chiếu</th><th>Chi nhánh</th><th>Nguồn</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        @forelse ($ves as $ve)
            @php
                $statusClass = $ve->trang_thai === 'da_thanh_toan' ? 'paid' : ($ve->trang_thai === 'da_huy' ? 'cancelled' : '');
                $statusLabel = ['cho_thanh_toan' => 'Chờ thanh toán', 'da_thanh_toan' => 'Đã thanh toán', 'da_huy' => 'Đã hủy'][$ve->trang_thai] ?? $ve->trang_thai;
            @endphp
            <tr>
                <td><strong>{{ $ve->ma_ve }}</strong><br><span class="muted">{{ $ve->ma_dat_ve ?: 'Không có mã đơn' }}</span></td>
                <td>{{ $ve->khach_ten ?: $ve->user?->name ?: 'Khách vãng lai' }}<br><span class="muted">{{ $ve->khach_so_dien_thoai ?: $ve->so_dien_thoai_khach ?: $ve->khach_email ?: '-' }}</span></td>
                <td>{{ $ve->suatChieu?->phim?->ten_phim ?: '-' }}<br><span class="muted">{{ $ve->suatChieu?->ngay_chieu ? \Carbon\Carbon::parse($ve->suatChieu->ngay_chieu)->format('d/m/Y') : '-' }} {{ $ve->suatChieu?->gio_bat_dau }}</span></td>
                <td>{{ $ve->suatChieu?->phongChieu?->chiNhanh?->ten_chi_nhanh ?: '-' }}</td>
                <td>{{ $ve->nguon_dat === 'online' ? 'Online' : 'Tại quầy' }}</td>
                <td>{{ number_format($ve->tong_tien, 0, ',', '.') }} đ</td>
                <td><span class="pill {{ $statusClass }}">{{ $statusLabel }}</span></td>
                <td><a class="btn btn-primary" href="{{ route('admin.ve.show', $ve) }}">Chi tiết</a></td>
            </tr>
        @empty <tr><td colspan="8">Không tìm thấy vé phù hợp.</td></tr> @endforelse
        </tbody>
    </table>
    <div style="margin-top:16px">{{ $ves->links('admin.partials.pagination') }}</div>
</section>
@endsection
