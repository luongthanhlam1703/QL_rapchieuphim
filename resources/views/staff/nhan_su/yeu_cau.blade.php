@extends('layouts.staff')
@section('tieu_de', 'Duyệt xin nghỉ & đổi ca')
@section('noi_dung')
@include('staff.nhan_su._tabs')
<div class="hr-page-heading"><div><h2>Yêu cầu của nhân viên</h2><p class="muted">Lịch ca chỉ thay đổi khi bạn duyệt. Đổi ca là chuyển ca cho người cùng vai trò trong chi nhánh.</p></div></div>
<section class="panel">
    <form method="GET" class="mgr-filterbar"><label for="trang_thai">Trạng thái</label><select id="trang_thai" name="trang_thai">@foreach(['cho_duyet'=>'Chờ duyệt','da_duyet'=>'Đã duyệt','tu_choi'=>'Từ chối','tat_ca'=>'Tất cả'] as $value=>$label)<option value="{{ $value }}" @selected($trangThai===$value)>{{ $label }}</option>@endforeach</select><button class="btn-primary">Lọc</button></form>
    @forelse($yeuCaus as $yc)
        <article class="hr-request">
            <div class="hr-page-heading"><div><h3>{{ $yc->loai==='nghi' ? 'Xin nghỉ' : 'Đổi ca' }} · {{ $yc->nhanVien?->ho_ten }}</h3><p class="muted">{{ \Carbon\Carbon::parse($yc->ca_goc['ngay_lam'])->format('d/m/Y') }} · {{ $yc->ca_goc['gio_bat_dau'] }}–{{ $yc->ca_goc['gio_ket_thuc'] }} · Gửi {{ $yc->created_at->format('d/m H:i') }}</p></div><span class="mgr-badge" data-tone="{{ ['cho_duyet'=>'warn','da_duyet'=>'ok','tu_choi'=>'danger'][$yc->trang_thai] }}">{{ ['cho_duyet'=>'Chờ duyệt','da_duyet'=>'Đã duyệt','tu_choi'=>'Từ chối'][$yc->trang_thai] }}</span></div>
            <p class="hr-reason">{{ $yc->ly_do }}</p>
            @if($yc->loai==='doi_ca')<p>Người nhận ca: <strong>{{ $yc->nhanVienThay?->ho_ten ?: 'Không còn khả dụng' }}</strong></p>@endif
            @if($yc->trang_thai==='cho_duyet')
                <form method="POST" action="{{ route('staff.quanly.yeucau.duyet',$yc) }}" class="hr-review-form">@csrf
                    <label for="phan-hoi-{{ $yc->id }}">Phản hồi (bắt buộc nếu từ chối)</label><input id="phan-hoi-{{ $yc->id }}" name="phan_hoi" maxlength="1000" value="{{ old('phan_hoi') }}" placeholder="Ghi lý do hoặc hướng dẫn cho nhân viên">
                    <div class="actions"><button name="quyet_dinh" value="duyet" class="btn-primary">Duyệt yêu cầu</button><button name="quyet_dinh" value="tu_choi" class="btn-danger">Từ chối</button></div>
                </form>
            @else<p class="muted">{{ $yc->nguoiDuyet?->ho_ten }} · {{ $yc->duyet_luc?->format('d/m/Y H:i') }}<br>{{ $yc->phan_hoi }}</p>@endif
        </article>
    @empty<div class="mgr-empty">@include('admin.partials.icon', ['name'=>'users'])<h3>Không có yêu cầu cần xử lý</h3><p class="muted">Yêu cầu xin nghỉ và đổi ca của nhân viên sẽ xuất hiện tại đây.</p></div>@endforelse
    {{ $yeuCaus->links('admin.partials.pagination') }}
</section>
@endsection
