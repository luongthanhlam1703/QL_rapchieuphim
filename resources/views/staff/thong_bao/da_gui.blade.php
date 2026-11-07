@extends('layouts.staff')
@section('tieu_de', 'Thông báo đã gửi')
@section('noi_dung')
<nav class="hr-tabs"><a href="{{ route('staff.quanly.thongbao.tao') }}">Soạn thông báo</a><a class="is-active" href="{{ route('staff.quanly.thongbao.dagui') }}">Đã gửi & trạng thái đọc</a></nav>
<section class="panel"><h2>Theo dõi thông báo đã gửi</h2><p class="muted">Mỗi dòng là một người nhận trong chi nhánh. “Đã đọc” được ghi nhận khi nhân viên đánh dấu thông báo đã đọc.</p>
<table><thead><tr><th>Tiêu đề</th><th>Người nhận</th><th>Gửi lúc</th><th>Trạng thái đọc</th></tr></thead><tbody>
@forelse($thongBaos as $tb)<tr><td><strong>{{ $tb->data['tieu_de'] }}</strong><details><summary>Xem nội dung</summary><p class="hr-reason">{{ $tb->data['noi_dung'] }}</p></details></td><td>{{ $tb->notifiable?->ho_ten }}</td><td>{{ $tb->created_at->format('d/m/Y H:i') }}</td><td><span class="badge">{{ $tb->read_at ? 'Đã đọc '.$tb->read_at->format('d/m H:i') : 'Chưa đọc' }}</span></td></tr>@empty<tr><td colspan="4">Chưa có thông báo được gửi bằng chức năng này.</td></tr>@endforelse
</tbody></table>{{ $thongBaos->links('admin.partials.pagination') }}</section>
@endsection
