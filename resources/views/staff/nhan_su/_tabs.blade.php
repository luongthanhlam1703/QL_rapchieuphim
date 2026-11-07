<nav class="hr-tabs" aria-label="Quản lý nhân sự">
    @foreach ([['staff.quanly.nhansu', 'staff.quanly.nhansu', 'Hôm nay'], ['staff.quanly.nhanvien.danhsach', 'staff.quanly.nhanvien.*', 'Hồ sơ nhân viên'], ['staff.quanly.phanca.tuan', 'staff.quanly.phanca.*', 'Lịch & phân ca'], ['staff.quanly.yeucau.index', 'staff.quanly.yeucau.*', 'Duyệt yêu cầu'], ['staff.quanly.nhatky', 'staff.quanly.nhatky', 'Nhật ký truy cập']] as [$route, $match, $label])
        <a href="{{ route($route) }}" class="{{ request()->routeIs($match) ? 'is-active' : '' }}" @if(request()->routeIs($match)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
