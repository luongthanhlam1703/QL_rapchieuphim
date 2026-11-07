@extends('layouts.staff')
@section('tieu_de', 'Gửi thông báo cho nhân viên')
@section('noi_dung')
@include('staff.quan_ly._menu')
<nav class="hr-tabs"><a class="is-active" href="{{ route('staff.quanly.thongbao.tao') }}">Soạn thông báo</a><a href="{{ route('staff.quanly.thongbao.dagui') }}">Đã gửi & trạng thái đọc</a></nav>
<div class="panel">
    <h2>Gửi thông báo cho nhân viên</h2>
    <p class="muted">Gửi lịch họp, nhắc việc và cập nhật vận hành đến nhân viên trong chi nhánh.</p>
    <form method="POST" action="{{ route('staff.quanly.thongbao.gui') }}" class="manager-message-form">
        @csrf
        <p><label for="nhan_vien_id">Người nhận</label><br>
        <select id="nhan_vien_id" name="nhan_vien_id"><option value="">Tất cả nhân viên trong chi nhánh</option>
        @foreach ($nhanViens as $nhanVien)<option value="{{ $nhanVien->id }}" @selected(old('nhan_vien_id') == $nhanVien->id)>{{ $nhanVien->ho_ten }}</option>@endforeach
        </select></p>
        <p><label for="tieu_de">Tiêu đề</label><br><input id="tieu_de" name="tieu_de" value="{{ old('tieu_de') }}" maxlength="200" required style="width:100%"></p>
        <p><label for="noi_dung">Nội dung</label><br><textarea id="noi_dung" name="noi_dung" rows="6" maxlength="5000" required style="width:100%;padding:10px;box-sizing:border-box">{{ old('noi_dung') }}</textarea></p>
        <div class="actions"><button class="btn-primary" type="submit">Gửi thông báo</button><a href="{{ route('staff.quan_ly') }}">Quay lại tổng quan</a></div>
    </form>
</div>
@endsection
