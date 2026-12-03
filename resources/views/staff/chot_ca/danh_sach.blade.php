@extends($quanLy ? 'layouts.manager' : 'layouts.seller', ['isCashier' => ! $quanLy])
@section('tieu_de', 'Chốt ca thu ngân')
@section('noi_dung')
    <section class="panel">
        <p>Ca làm đã kết thúc có thể gửi số liệu cho quản lý đối chiếu.</p>
        @if ($quanLy)
            <a href="{{ route('staff.quanly.chotca.index', request()->boolean('cho_duyet') ? [] : ['cho_duyet' => 1]) }}">{{ request()->boolean('cho_duyet') ? 'Xem tất cả ca' : 'Chỉ xem ca chờ xác nhận' }}</a>
        @endif
        <div class="mgr-table-wrap">
            <table class="mgr-table">
                <thead><tr><th>Ngày</th><th>Thu ngân</th><th>Giờ làm thực tế</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                    @forelse ($ca as $dong)
                        <tr>
                            <td>{{ $dong->ngay_lam->format('d/m/Y') }}</td>
                            <td>{{ $dong->nhanVien?->ho_ten }}</td>
                            <td>{{ $dong->bat_dau_thuc_te->format('H:i') }}–{{ $dong->ket_thuc_thuc_te->format('d/m H:i') }}</td>
                            <td>{{ $dong->chotThuNgan?->xac_nhan_luc ? 'Đã xác nhận' : ($dong->chotThuNgan ? 'Chờ quản lý xác nhận' : 'Chưa gửi') }}</td>
                            <td><a href="{{ route($quanLy ? 'staff.quanly.chotca.show' : 'staff.thungan.chotca.show', $dong) }}">Xem ca</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Chưa có ca thu ngân đã kết thúc.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $ca->links('admin.partials.pagination') }}
    </section>
@endsection
