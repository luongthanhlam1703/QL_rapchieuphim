@if (auth('staff')->user()?->vai_tro === 'quan_ly')
    @if(request()->routeIs('staff.quanly.nhanvien.*', 'staff.quanly.phanca.*', 'staff.quanly.nhatky', 'staff.quanly.lichsu'))
        @include('staff.nhan_su._tabs')
    @endif
@else
@php
    $chiNhanhIdMenu = auth('staff')->user()?->chi_nhanh_id;
    $soBaoLoiMoiMenu = $chiNhanhIdMenu
        ? \App\Models\BaoTri::where('trang_thai', 'moi')
            ->whereHas('phongChieu', fn ($query) => $query->where('chi_nhanh_id', $chiNhanhIdMenu))
            ->count()
        : 0;
    $tabsQuanLy = [
        ['label' => 'Gửi thông báo', 'route' => 'staff.quanly.thongbao.tao', 'active' => request()->routeIs('staff.quanly.thongbao.*')],
        ['label' => 'Tổng quan', 'route' => 'staff.quan_ly', 'active' => request()->routeIs('staff.quan_ly')],
        ['label' => 'Nhân viên', 'route' => 'staff.quanly.nhanvien.danhsach', 'active' => request()->routeIs('staff.quanly.nhanvien.*')],
        ['label' => 'Phân ca', 'route' => 'staff.quanly.phanca.danhsach', 'active' => request()->routeIs('staff.quanly.phanca.*')],
        ['label' => 'Nhật ký đăng nhập', 'route' => 'staff.quanly.nhatky', 'active' => request()->routeIs('staff.quanly.nhatky')],
        ['label' => 'Lịch sử thay đổi', 'route' => 'staff.quanly.lichsu', 'active' => request()->routeIs('staff.quanly.lichsu')],
        ['label' => 'Thống kê', 'route' => 'staff.quanly.thongke', 'active' => request()->routeIs('staff.quanly.thongke')],
        ['label' => 'Phòng & sự cố', 'route' => 'staff.quanly.baotri.danhsach', 'active' => request()->routeIs('staff.quanly.baotri.*'), 'badge' => $soBaoLoiMoiMenu],
    ];
@endphp

<div class="mgr-card">
    <div class="mgr-tabs">
        @foreach ($tabsQuanLy as $tab)
            <a href="{{ route($tab['route']) }}"
               class="{{ $tab['active'] ? 'is-active' : '' }}">
                {{ $tab['label'] }}
                @if (isset($tab['badge']) && $tab['badge'] > 0)
                    <span class="mgr-badge" data-tone="warn">{{ $tab['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </div>
</div>
@endif
