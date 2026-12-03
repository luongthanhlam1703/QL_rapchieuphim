@php
    $mgrPending = \App\Models\YeuCauCa::where('chi_nhanh_id', auth('staff')->user()->chi_nhanh_id)->where('trang_thai', 'cho_duyet')->count();
    $mgrJournal = request()->routeIs('staff.quanly.nhatky', 'staff.quanly.lichsu');
@endphp
<nav class="mgr-tabs" aria-label="Quản lý nhân sự">
    @foreach ([
        ['staff.quanly.nhansu', 'staff.quanly.nhansu', 'Hôm nay'],
        ['staff.quanly.phanca.tuan', 'staff.quanly.phanca.*', 'Lịch & phân ca'],
        ['staff.quanly.yeucau.index', 'staff.quanly.yeucau.*', 'Duyệt yêu cầu'],
        ['staff.quanly.nhanvien.danhsach', 'staff.quanly.nhanvien.*', 'Hồ sơ nhân viên'],
        ['staff.quanly.nhatky', ['staff.quanly.nhatky', 'staff.quanly.lichsu'], 'Nhật ký'],
    ] as [$route, $match, $label])
        <a href="{{ route($route) }}" @class(['is-active' => request()->routeIs(...(array) $match)]) @if(request()->routeIs(...(array) $match)) aria-current="page" @endif>
            {{ $label }}@if($route === 'staff.quanly.yeucau.index' && $mgrPending > 0)<span class="mgr-badge" data-tone="warn">{{ $mgrPending }}</span>@endif
        </a>
    @endforeach
</nav>
@if ($mgrJournal)
    <nav class="mgr-segmented" aria-label="Loại nhật ký">
        <a href="{{ route('staff.quanly.nhatky') }}" @class(['is-active' => request()->routeIs('staff.quanly.nhatky')]) @if(request()->routeIs('staff.quanly.nhatky')) aria-current="page" @endif>Truy cập</a>
        <a href="{{ route('staff.quanly.lichsu') }}" @class(['is-active' => request()->routeIs('staff.quanly.lichsu')]) @if(request()->routeIs('staff.quanly.lichsu')) aria-current="page" @endif>Thay đổi</a>
    </nav>
@endif
