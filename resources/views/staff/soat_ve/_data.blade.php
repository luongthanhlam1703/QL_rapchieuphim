<div class="seller-workspace">
    <div class="seller-stats" aria-label="Thống kê vé theo ngày chiếu">
        <div class="seller-stat">@include('admin.partials.icon', ['name' => 'ticket'])<span>Vé đã bán / đã thanh toán</span><strong>{{ $tongVeDaBan }}</strong><small>{{ $ngay }} · {{ $nguon === 'truc_tiep' ? 'Thu ngân / tại quầy' : ($nguon === 'online' ? 'Online' : 'Tất cả nguồn') }}</small></div>
        <div class="seller-stat">@include('admin.partials.icon', ['name' => 'receipt'])<span>Chưa vào rạp</span><strong>{{ $soVeChuaSoat }}</strong><small>Không bao gồm vé chưa trả tiền hoặc đã hủy</small></div>
        <div class="seller-stat">@include('admin.partials.icon', ['name' => 'chart'])<span>Đã vào rạp</span><strong>{{ $soVeDaSoat }}</strong><small>{{ $tongVeDaBan ? round($soVeDaSoat * 100 / $tongVeDaBan) : 0 }}% số vé đã bán trong phạm vi chọn</small></div>
    </div>
    @if ($thongBaoMaDon)<div class="panel usher-alert" role="alert">{{ $thongBaoMaDon }}</div>
    @elseif (request('ma_ve') && ! $ve)<div class="panel usher-alert">Không tìm thấy vé.</div>
    @elseif ($ve)
        <div class="panel usher-alert">{{ $lyDoKhongTheSoat ?: ($ve->da_soat_ve ? 'Vé đã vào rạp, không thể dùng lần nữa.' : 'Đã tra cứu vé. Dùng ô quét phía trên để ghi nhận vào rạp.') }} · {{ $ve->ma_ve }}</div>
    @endif
    <section class="panel usher-list">
        <nav class="work-tabs" aria-label="Trạng thái vào rạp">@foreach (['chua_vao' => 'Chưa vào rạp', 'da_vao' => 'Đã vào rạp', 'tat_ca' => 'Tất cả vé đã bán'] as $tab => $label)<a href="{{ route('staff.soat_ve', array_merge(request()->except(['page','ma_ve']), ['trang_thai' => $tab])) }}" class="{{ $trangThai === $tab ? 'is-active' : '' }}" @if ($trangThai === $tab) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav>
        <div class="seller-list-heading"><h2>Danh sách vé</h2><span>{{ $veDanhSach->total() }} kết quả · Tự cập nhật mỗi 10 giây</span></div>
        <div class="usher-table-scroll"><table><thead><tr><th>Mã vé / Đơn</th><th>Khách</th><th>Phim / Suất</th><th>Phòng / Ghế</th><th>Nguồn</th><th>Vào rạp</th><th>Nhân viên soát</th></tr></thead><tbody>
        @forelse ($veDanhSach as $ticket)<tr>
            <td><strong>{{ $ticket->ma_ve }}</strong><br><span class="muted">{{ $ticket->ma_dat_ve ?: '—' }}</span></td>
            <td>{{ $ticket->khach_ten ?: $ticket->bill_ten_khach ?: 'Khách tại quầy' }}</td>
            <td>{{ $ticket->suatChieu->phim->ten_phim }}<br><span class="muted">{{ substr($ticket->suatChieu->gio_bat_dau, 0, 5) }}</span></td>
            <td>{{ $ticket->suatChieu->phongChieu->ten_phong }} · <strong>{{ $ticket->ghe?->ky_hieu_ghe }}</strong></td>
            <td>{{ $ticket->nguon_dat === 'truc_tiep' ? 'Thu ngân' : 'Online' }}</td>
            <td><span class="badge {{ $ticket->da_soat_ve ? 'success' : 'warning' }}">{{ $ticket->da_soat_ve ? 'Đã vào' : 'Chưa vào' }}</span>@if ($ticket->soat_luc)<br><span class="muted">{{ $ticket->soat_luc->format('d/m/Y H:i:s') }}</span>@endif</td>
            <td>{{ $ticket->soat_boi ?: '—' }}</td>
        </tr>@empty<tr><td colspan="7" class="seller-empty">Không có vé phù hợp. Vé sẽ xuất hiện khi Thu ngân xác nhận thanh toán.</td></tr>@endforelse
        </tbody></table></div>{{ $veDanhSach->links('admin.partials.pagination') }}
    </section>
</div>
