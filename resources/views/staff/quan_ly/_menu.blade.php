@if (auth('staff')->user()?->vai_tro === 'quan_ly')
    @if(request()->routeIs('staff.quanly.nhanvien.*', 'staff.quanly.phanca.*', 'staff.quanly.nhatky'))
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
        ['label' => 'Thống kê', 'route' => 'staff.quanly.thongke', 'active' => request()->routeIs('staff.quanly.thongke')],
        ['label' => 'Phòng & sự cố', 'route' => 'staff.quanly.baotri.danhsach', 'active' => request()->routeIs('staff.quanly.baotri.*'), 'badge' => $soBaoLoiMoiMenu],
    ];
@endphp

<div class="panel" style="padding:12px; margin-bottom:16px;">
    <div class="actions" style="gap:8px; flex-wrap:wrap;">
        @foreach ($tabsQuanLy as $tab)
            <a href="{{ route($tab['route']) }}"
               class="{{ $tab['active'] ? 'btn-primary' : '' }}"
               style="{{ $tab['active'] ? '' : 'padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; background:#fff;' }}">
                {{ $tab['label'] }}
                @if (isset($tab['badge']) && $tab['badge'] > 0)
                    <span class="badge">{{ $tab['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </div>
</div>
@endif
