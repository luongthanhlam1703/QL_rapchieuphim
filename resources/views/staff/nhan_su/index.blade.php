@extends('layouts.staff')
@section('tieu_de', 'Nhân sự & ca làm')
@section('noi_dung')
@include('staff.nhan_su._tabs')
<div class="hr-page-heading"><div><h2>Nhân sự hôm nay</h2><p class="muted">Theo dõi ca thực tế và xử lý yêu cầu trong chi nhánh của bạn.</p></div><a class="btn btn-primary" href="{{ route('staff.quanly.phanca.themmoi') }}">+ Phân ca mới</a></div>
<div class="hr-summary">
    <a href="{{ route('staff.quanly.nhanvien.danhsach') }}"><span>Nhân viên đang làm</span><strong>{{ $tongHop['nhan_vien'] }}</strong><small>Xem hồ sơ nhân viên →</small></a>
    <div><span>Đang trong ca</span><strong>{{ $tongHop['dang_lam'] }}</strong><small>Đã ghi nhận bắt đầu</small></div>
    <div><span>Chưa ghi nhận vào ca</span><strong>{{ $tongHop['chua_vao'] }}</strong><small>Ca đã đến giờ bắt đầu</small></div>
    <a href="{{ route('staff.quanly.yeucau.index') }}" class="{{ $tongHop['cho_duyet'] ? 'needs-attention' : '' }}"><span>Yêu cầu chờ duyệt</span><strong>{{ $tongHop['cho_duyet'] }}</strong><small>Xin nghỉ / đổi ca →</small></a>
</div>
<section class="panel">
    <div class="hr-page-heading"><div><h3>Theo dõi ca làm</h3><p class="muted">Giờ làm được ghi nhận khi nhân viên bấm bắt đầu và kết thúc ca, không dựa vào trạng thái online.</p></div><a class="btn" href="{{ route('staff.quanly.phanca.tuan') }}">Xem lịch tuần</a></div>
    <form class="actions" method="GET"><label for="ngay">Ngày theo dõi</label><input id="ngay" type="date" name="ngay" value="{{ $ngay }}"><button type="submit" class="btn-primary">Xem</button></form>
    <table><thead><tr><th>Nhân viên</th><th>Ca dự kiến</th><th>Bắt đầu thực tế</th><th>Kết thúc thực tế</th><th>Tình trạng</th></tr></thead><tbody>
    @forelse($phanCas as $ca)
        <tr><td><strong>{{ $ca->nhanVien?->ho_ten }}</strong><br><span class="muted">{{ $ca->nhanVien?->email }}</span></td><td>{{ substr($ca->gio_bat_dau,0,5) }} – {{ substr($ca->gio_ket_thuc,0,5) }}</td><td>{{ $ca->bat_dau_thuc_te?->format('H:i d/m') ?: '—' }}</td><td>{{ $ca->ket_thuc_thuc_te?->format('H:i d/m') ?: '—' }}</td><td><span class="badge">{{ $ca->tinhTrang() }}</span></td></tr>
    @empty<tr><td colspan="5">Chưa có lịch ca. Chọn “Phân ca mới” để bắt đầu sắp lịch cho nhân viên.</td></tr>@endforelse
    </tbody></table>{{ $phanCas->links('admin.partials.pagination') }}
</section>
@endsection
