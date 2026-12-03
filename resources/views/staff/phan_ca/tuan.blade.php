@extends('layouts.staff')
@section('tieu_de', 'Lịch phân ca theo tuần')
@section('noi_dung')
@include('staff.nhan_su._tabs')
<div class="hr-page-heading"><div><h2>Lịch làm việc trong tuần</h2><p class="muted">{{ $dauTuan->format('d/m/Y') }} – {{ $cuoiTuan->format('d/m/Y') }} · Ô trống là ngày chưa có ca.</p></div><div class="actions"><a class="btn" href="{{ route('staff.quanly.saochep.xem', ['loai' => 'ca-lam']) }}">Sao chép ca làm</a><a class="btn btn-primary" href="{{ route('staff.quanly.phanca.themmoi') }}">+ Phân ca mới</a></div></div>
<section class="panel">
    <div class="actions hr-week-toolbar"><a href="{{ route('staff.quanly.phanca.tuan', ['ngay'=>$dauTuan->copy()->subWeek()->toDateString()]) }}">← Tuần trước</a><a href="{{ route('staff.quanly.phanca.tuan') }}">Tuần này</a><a href="{{ route('staff.quanly.phanca.tuan', ['ngay'=>$dauTuan->copy()->addWeek()->toDateString()]) }}">Tuần sau →</a><a href="{{ route('staff.quanly.phanca.danhsach') }}">Danh sách theo ngày</a></div>
    <form class="mgr-filterbar" method="GET"><label for="ngay">Chọn ngày trong tuần</label><input id="ngay" name="ngay" type="date" value="{{ $dauTuan->toDateString() }}"><button class="btn-primary">Xem lịch</button></form>
    <div class="mgr-table-wrap" tabindex="0"><table class="mgr-table hr-week-table"><thead><tr><th>Nhân viên</th>@foreach($ngays as $ngay)<th class="{{ $ngay->isToday() ? 'is-today' : '' }}">{{ ['T2','T3','T4','T5','T6','T7','CN'][$loop->index] }}<br>{{ $ngay->format('d/m') }}</th>@endforeach</tr></thead><tbody>
    @forelse($nhanViens as $nhanVien)<tr><td><strong>{{ $nhanVien->ho_ten }}</strong></td>
        @foreach($ngays as $ngay)<td class="{{ $ngay->isToday() ? 'is-today' : '' }}">
            @forelse($nhanVien->phanCas->filter(fn($ca)=>$ca->ngay_lam->isSameDay($ngay)) as $ca)
                <a class="hr-shift-chip {{ $ca->trang_thai !== 'di_lam' ? 'is-off' : '' }}" href="{{ $ca->bat_dau_thuc_te ? route('staff.quanly.nhansu',['ngay'=>$ngay->toDateString()]) : route('staff.quanly.phanca.sua',$ca) }}"><strong>{{ substr($ca->gio_bat_dau,0,5) }}–{{ substr($ca->gio_ket_thuc,0,5) }}</strong><small>{{ $ca->tinhTrang() }}</small></a>
            @empty<a class="hr-add-shift" href="{{ route('staff.quanly.phanca.themmoi', ['ngay'=>$ngay->toDateString(), 'nhan_vien_id'=>$nhanVien->id]) }}" aria-label="Phân ca cho {{ $nhanVien->ho_ten }} ngày {{ $ngay->format('d/m') }}">+ Ca</a>@endforelse
        </td>@endforeach
    </tr>@empty<tr><td colspan="8">@include('staff.quan_ly._empty', ['message' => 'Chưa có nhân viên đang làm việc trong chi nhánh.'])</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
