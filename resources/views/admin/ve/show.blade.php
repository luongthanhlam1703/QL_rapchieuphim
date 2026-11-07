@extends('layouts.admin')

@section('title', 'Chi tiết vé')
@section('page_title', 'Chi tiết vé ' . $ve->ma_ve)

@push('styles')
<style>
    .ticket-detail { max-width: 980px; margin: 0 auto; } .detail-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
    .detail-head h2 { margin: 0; font-size: 22px; } .detail-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .section { background: #fff; border: 1px solid #e5e7eb; padding: 18px; } .section.full { grid-column: 1 / -1; } .section h3 { margin: 0 0 14px; font-size: 17px; }
    .info { display: grid; grid-template-columns: 160px 1fr; gap: 9px 12px; } .info dt { color: #64748b; font-weight: 700; } .info dd { margin: 0; font-weight: 700; }
    .combo-table { width: 100%; border-collapse: collapse; } .combo-table th, .combo-table td { padding: 9px; border-bottom: 1px solid #e5e7eb; text-align: left; }
    .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 8px 14px; border: 0; border-radius: 6px; background: #e5e7eb; color: #111827; font-weight: 800; text-decoration: none; cursor: pointer; } .btn-danger { background: #ef4444; color: #fff; }
    .cancel-form textarea { width: 100%; min-height: 90px; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; resize: vertical; font: inherit; margin-bottom: 10px; }
    .audit { background: #fff1f2; border-color: #fecdd3; }
    @media (max-width: 760px) { .detail-grid { grid-template-columns: 1fr; } .section.full { grid-column: auto; } .info { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<section class="ticket-detail">
    <div class="detail-head"><h2>{{ $ve->ma_ve }}</h2><a class="btn" href="{{ route('admin.ve.index') }}">Quay lại</a></div>
    <div class="detail-grid">
        <div class="section"><h3>Thông tin vé</h3><dl class="info">
            <dt>Mã đặt vé</dt><dd>{{ $ve->ma_dat_ve ?: '-' }}</dd><dt>Trạng thái</dt><dd>{{ ['cho_thanh_toan' => 'Chờ thanh toán', 'da_thanh_toan' => 'Đã thanh toán', 'da_huy' => 'Đã hủy'][$ve->trang_thai] ?? $ve->trang_thai }}</dd>
            <dt>Nguồn đặt</dt><dd>{{ $ve->nguon_dat === 'online' ? 'Online' : 'Tại quầy' }}</dd><dt>Ghế</dt><dd>{{ $ve->ghe?->ky_hieu_ghe ?: '-' }}</dd><dt>Tổng tiền</dt><dd>{{ number_format($ve->tong_tien, 0, ',', '.') }} đ</dd>
        </dl></div>
        <div class="section"><h3>Khách hàng</h3><dl class="info">
            <dt>Họ tên</dt><dd>{{ $ve->khach_ten ?: $ve->user?->name ?: 'Khách vãng lai' }}</dd><dt>Email</dt><dd>{{ $ve->khach_email ?: $ve->user?->email ?: '-' }}</dd><dt>Số điện thoại</dt><dd>{{ $ve->khach_so_dien_thoai ?: $ve->so_dien_thoai_khach ?: $ve->user?->so_dien_thoai ?: '-' }}</dd><dt>Tài khoản</dt><dd>{{ $ve->user?->username ?: '-' }}</dd>
        </dl></div>
        <div class="section full"><h3>Suất chiếu</h3><dl class="info">
            <dt>Phim</dt><dd>{{ $ve->suatChieu?->phim?->ten_phim ?: '-' }}</dd><dt>Chi nhánh</dt><dd>{{ $ve->suatChieu?->phongChieu?->chiNhanh?->ten_chi_nhanh ?: '-' }}</dd><dt>Phòng</dt><dd>{{ $ve->suatChieu?->phongChieu?->ten_phong ?: '-' }}</dd><dt>Thời gian</dt><dd>{{ $ve->suatChieu?->ngay_chieu ? \Carbon\Carbon::parse($ve->suatChieu->ngay_chieu)->format('d/m/Y') : '-' }} {{ $ve->suatChieu?->gio_bat_dau }}</dd>
        </dl></div>
        <div class="section full"><h3>Thông tin hóa đơn</h3><dl class="info">
            <dt>Tiền vé</dt><dd>{{ number_format($ve->bill_tien_ve ?? 0, 0, ',', '.') }} đ</dd><dt>Tiền combo</dt><dd>{{ number_format($ve->bill_tien_combo ?? 0, 0, ',', '.') }} đ</dd><dt>Tiền giảm</dt><dd>-{{ number_format($ve->bill_tien_giam ?? 0, 0, ',', '.') }} đ</dd><dt>Tổng hóa đơn</dt><dd>{{ number_format($ve->bill_tong_tien ?? $ve->tong_tien, 0, ',', '.') }} đ</dd><dt>Phương thức</dt><dd>{{ $ve->bill_phuong_thuc ?: '-' }}</dd><dt>Ngày giao dịch</dt><dd>{{ $ve->bill_ngay_giao_dich?->format('d/m/Y H:i') ?: '-' }}</dd>
        </dl></div>
        @if ($ve->veCombos->isNotEmpty())<div class="section full"><h3>Combo dịch vụ</h3><table class="combo-table"><thead><tr><th>Combo</th><th>Số lượng</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead><tbody>@foreach ($ve->veCombos as $veCombo)<tr><td>{{ $veCombo->comboDichVu?->ten_combo }}</td><td>{{ $veCombo->so_luong }}</td><td>{{ number_format($veCombo->don_gia, 0, ',', '.') }} đ</td><td>{{ number_format($veCombo->don_gia * $veCombo->so_luong, 0, ',', '.') }} đ</td></tr>@endforeach</tbody></table></div>@endif
        @if ($ve->trang_thai === 'da_huy')
            <div class="section full audit"><h3>Thông tin hủy vé</h3><dl class="info"><dt>Lý do</dt><dd>{{ $ve->ly_do_huy ?: 'Không có ghi chú' }}</dd><dt>Hủy bởi</dt><dd>{{ $ve->huy_boi ?: '-' }}</dd><dt>Hủy lúc</dt><dd>{{ $ve->huy_luc?->format('d/m/Y H:i') ?: '-' }}</dd></dl></div>
        @else
            <div class="section full"><h3>Hủy vé đặc cách</h3><form class="cancel-form" method="POST" action="{{ route('admin.ve.huydaccach', $ve) }}" onsubmit="return xacNhanHuyDacCach(this)">@csrf<textarea name="ly_do" maxlength="500" required placeholder="Nhập lý do hủy vé">{{ old('ly_do') }}</textarea><button class="btn btn-danger" type="submit">Hủy vé đặc cách</button></form></div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
    function xacNhanHuyDacCach(form) {
        const lyDo = form.querySelector('[name="ly_do"]');
        if (!lyDo || !lyDo.value.trim()) {
            alert('Vui lòng nhập lý do hủy vé.');
            lyDo?.focus();
            return false;
        }
        return confirm('Bạn chắc chắn muốn hủy vé đặc cách?');
    }
</script>
@endpush
