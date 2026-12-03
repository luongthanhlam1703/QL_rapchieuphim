@extends('layouts.manager')
@section('tieu_de', 'Tổng quan chi nhánh')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/manager-overview.css') }}?v={{ filemtime(public_path('css/manager-overview.css')) }}">
@endpush
@section('noi_dung')
@php
    $mgrPendingTotal = $yeuCauChoDuyet + $baoLoiMoi + $baoLoiChoMoLai + $soCaChuaBatDau + $baoPhongChoDuyet + $baoPhongCanDoiSoat + $chotCaChoDuyet;
    $mgrRoomCount = $suatChieusHomNay->pluck('phong_chieu_id')->unique()->count();
    $mgrMovieCount = $suatChieusHomNay->pluck('phim_id')->unique()->count();
@endphp
<div class="mgr-overview">
    <div class="mgr-overview-toolbar">
        <p>Theo dõi lịch chiếu, nhân sự và các việc cần xử lý.</p>
        <div class="mgr-overview-actions">
            <a href="{{ route('staff.quanly.phanca.tuan') }}">@include('admin.partials.icon', ['name' => 'calendar'])<span>Lịch phân ca</span></a>
            <a href="{{ route('staff.quanly.suatchieu.themmoi') }}" class="mgr-overview-primary">@include('admin.partials.icon', ['name' => 'plus'])<span>Thêm suất chiếu</span></a>
        </div>
    </div>

    <section class="mgr-overview-priority" aria-labelledby="mgr-urgent">
        <header class="mgr-overview-section-head">
            <div class="mgr-overview-section-label">@include('admin.partials.icon', ['name' => 'bell'])<h2 id="mgr-urgent">Cần xử lý ngay</h2></div>
            <span class="mgr-overview-state" data-tone="{{ $mgrPendingTotal ? 'warn' : 'ok' }}"><span class="mgr-dot" aria-hidden="true"></span>{{ $mgrPendingTotal ? $mgrPendingTotal.' mục đang chờ xử lý' : 'Không có mục chờ xử lý' }}</span>
        </header>
        <div class="mgr-overview-alerts">
            @foreach ([
                ['Yêu cầu ca chờ duyệt', $yeuCauChoDuyet, 'warn', 'users', route('staff.quanly.yeucau.index')],
                ['Báo lỗi chờ xác nhận', $baoLoiMoi, 'danger', 'shield', route('staff.quanly.baotri.danhsach', ['tab' => 'cho_xac_nhan'])],
                ['Chờ mở lại', $baoLoiChoMoLai, 'info', 'building', route('staff.quanly.baotri.danhsach', ['tab' => 'cho_mo_lai'])],
                ['Ca chưa bắt đầu', $soCaChuaBatDau, 'warn', 'calendar', route('staff.quanly.nhansu')],
                ['Đơn bao phòng mới', $baoPhongChoDuyet, 'info', 'calendar', route('staff.quanly.baophong.index', ['loc' => 'cho_duyet'])],
                ['Bao phòng cần đối soát', $baoPhongCanDoiSoat, 'warn', 'receipt', route('staff.quanly.baophong.index', ['loc' => 'can_doi_soat'])],
                ['Chốt ca chờ xác nhận', $chotCaChoDuyet, 'warn', 'receipt', route('staff.quanly.chotca.index', ['cho_duyet' => 1])],
                ['Sự cố ảnh hưởng lịch trong 2 giờ tới', $suCoAnhHuong, 'danger', 'shield', route('staff.quanly.baotri.danhsach', ['tab' => 'dang_mo'])],
            ] as [$label, $count, $tone, $icon, $url])
                <a href="{{ $url }}" @class(['mgr-overview-alert', 'is-empty' => $count == 0]) data-tone="{{ $tone }}">
                    <span class="mgr-overview-alert-icon">@include('admin.partials.icon', ['name' => $icon])</span>
                    <span class="mgr-overview-alert-label"><span>{{ $label }}</span><small>{{ $count ? 'Xem và xử lý' : 'Không có việc chờ' }}</small></span>
                    <strong>{{ number_format($count, 0, ',', '.') }}</strong><span class="mgr-overview-arrow" aria-hidden="true">›</span>
                </a>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="mgr-today" class="mgr-overview-performance">
        <header class="mgr-overview-section-head"><h2 id="mgr-today">Vận hành hôm nay</h2><a class="mgr-overview-text-link" href="{{ route('staff.quanly.thongke') }}">Xem báo cáo @include('admin.partials.icon', ['name' => 'external'])</a></header>
        <div class="mgr-overview-metrics">
            <article class="mgr-overview-revenue">
                <span class="mgr-overview-metric-label">@include('admin.partials.icon', ['name' => 'chart']) Doanh thu hôm nay</span>
                <strong>{{ number_format($tongQuan['doanh_thu'], 0, ',', '.') }} <small>₫</small></strong>
                <span class="mgr-overview-metric-note">{{ number_format($tongQuan['ve_da_thanh_toan'], 0, ',', '.') }} vé đã bán</span>
            </article>
            @foreach ([
                ['Đơn quầy chờ thanh toán', $donQuayChoThanhToan, 'receipt', 'Đơn chưa hoàn tất'],
                ['Vé chưa soát', $veChuaSoatHomNay, 'ticket', 'Suất chiếu hôm nay'],
                ['Combo chờ giao', $comboChoGiao, 'gift', 'Phần chưa giao'],
                ['Phiếu cần hoàn tiền', $thongKeHoanTien['so_ve'], 'receipt', number_format($thongKeHoanTien['so_tien'], 0, ',', '.') . ' đ đang chờ hoàn'],
            ] as [$label, $value, $icon, $note])
                <article class="mgr-overview-metric"><span class="mgr-overview-metric-label">@include('admin.partials.icon', ['name' => $icon]) {{ $label }}</span><strong>{{ number_format($value, 0, ',', '.') }}</strong><span class="mgr-overview-metric-note">{{ $note }}</span></article>
            @endforeach
            <article class="mgr-overview-metric"><span class="mgr-overview-metric-label">@include('admin.partials.icon', ['name' => 'users']) Nhân viên đang trong ca</span><strong>{{ $soNhanVienTrongCa }} <small>/ {{ $soNhanVienCoCa }}</small></strong><span class="mgr-overview-metric-note">Đã bắt đầu / có ca</span></article>
        </div>
    </section>

    <div class="mgr-overview-workspace">
        <section class="mgr-overview-panel" aria-labelledby="mgr-employees">
            <header class="mgr-overview-panel-head">
                <div class="mgr-overview-panel-title"><span class="mgr-overview-panel-icon">@include('admin.partials.icon', ['name' => 'users'])</span><div><h2 id="mgr-employees">Nhân viên hôm nay</h2><p>{{ $nhanViensHomNay->count() }} nhân viên · {{ $soNhanVienCoCa }} người có lịch ca</p></div></div>
                <a href="{{ route('staff.quanly.nhansu') }}" class="mgr-overview-text-link">Chi tiết <span aria-hidden="true">→</span></a>
            </header>
            <div class="mgr-table-wrap mgr-overview-staff-scroll" tabindex="0" role="region" aria-label="Nhân viên hôm nay">
                <table class="mgr-table mgr-overview-staff-table">
                    <thead><tr><th>Nhân viên</th><th>Vai trò</th><th>Ca hôm nay</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                        @forelse ($nhanViensHomNay as $nhanVien)
                            <tr>
                                <td><div class="mgr-overview-person"><span class="mgr-overview-avatar" aria-hidden="true">{{ mb_substr($nhanVien->ho_ten, 0, 1) }}</span><div><strong>{{ $nhanVien->ho_ten }}</strong><span class="mgr-overview-presence" data-tone="{{ $nhanVien->dangOnline() ? 'ok' : 'info' }}"><span @class(['mgr-dot', 'mgr-overview-offline' => ! $nhanVien->dangOnline()]) aria-hidden="true"></span>{{ $nhanVien->dangOnline() ? 'Online' : 'Offline' }}</span></div></div></td>
                                <td>{{ $vaiTros[$nhanVien->vai_tro] ?? $nhanVien->vai_tro }}</td>
                                <td>@forelse ($nhanVien->phanCas as $ca)<div class="mgr-overview-shift">{{ substr($ca->gio_bat_dau, 0, 5) }}–{{ substr($ca->gio_ket_thuc, 0, 5) }}</div>@empty <span class="mgr-overview-muted">—</span> @endforelse</td>
                                <td>@forelse ($nhanVien->phanCas as $ca)
                                    @include('staff.quan_ly._shift_status', ['ca' => $ca])
                                @empty <span class="mgr-badge mgr-overview-unassigned">Chưa xếp ca</span> @endforelse</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">@include('staff.quan_ly._empty', ['message' => 'Chưa có nhân viên vận hành đang làm trong chi nhánh.', 'hint' => 'Thêm nhân viên từ mục Hồ sơ nhân viên.'])</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <footer class="mgr-overview-panel-foot"><span><strong>{{ $soNhanVienTrongCa }}/{{ $soNhanVienCoCa }}</strong> nhân viên đang trong ca</span><a class="mgr-overview-text-link" href="{{ route('staff.quanly.phanca.tuan') }}">Phân ca <span aria-hidden="true">→</span></a></footer>
        </section>

        <section class="mgr-overview-panel" aria-labelledby="mgr-shows">
            <header class="mgr-overview-panel-head">
                <div class="mgr-overview-panel-title"><span class="mgr-overview-panel-icon">@include('admin.partials.icon', ['name' => 'film'])</span><div><h2 id="mgr-shows">Suất chiếu hôm nay <span class="mgr-overview-count">{{ $suatChieusHomNay->count() }}</span></h2><p>{{ $mgrMovieCount }} phim · {{ $mgrRoomCount }} phòng chiếu</p></div></div>
                <a class="mgr-overview-icon-link" href="{{ route('staff.quanly.suatchieu.themmoi') }}" aria-label="Thêm suất chiếu" title="Thêm suất chiếu">@include('admin.partials.icon', ['name' => 'plus'])</a>
            </header>
            <div class="mgr-overview-schedule" tabindex="0" role="region" aria-label="Lịch suất chiếu hôm nay">
                @forelse ($suatChieusHomNay as $suat)
                    @php
                        $sucChua = $suat->phongChieu?->ghes_count ?: ($suat->phongChieu?->suc_chua ?? 0);
                        $batDau = \Carbon\Carbon::parse($suat->ngay_chieu.' '.$suat->gio_bat_dau);
                        $ketThuc = \Carbon\Carbon::parse($suat->ngay_chieu.' '.$suat->gio_ket_thuc);
                        if ($ketThuc->lte($batDau)) { $ketThuc->addDay(); }
                        [$nhanSuat, $toneSuat, $stateSuat] = now()->lt($batDau) ? ['Sắp chiếu', 'info', 'upcoming'] : (now()->lte($ketThuc) ? ['Đang chiếu', 'ok', 'current'] : ['Đã kết thúc', 'info', 'past']);
                    @endphp
                    <article class="mgr-overview-show" data-state="{{ $stateSuat }}">
                        <div class="mgr-overview-show-time"><strong>{{ substr($suat->gio_bat_dau, 0, 5) }}</strong><small>{{ substr($suat->gio_ket_thuc, 0, 5) }}</small></div>
                        <div class="mgr-overview-show-body"><div class="mgr-overview-show-heading"><strong>{{ $suat->phim?->ten_phim ?: 'Không rõ phim' }}</strong><span class="mgr-badge" data-tone="{{ $toneSuat }}">{{ $nhanSuat }}</span></div><p>{{ $suat->phongChieu?->ten_phong }} · {{ $suat->dinh_dang ?: '2D' }}</p><div class="mgr-overview-capacity"><progress class="mgr-progress" value="{{ $suat->ve_da_ban }}" max="{{ max(1, $sucChua) }}" aria-label="Vé đã bán của suất {{ substr($suat->gio_bat_dau, 0, 5) }}"></progress><small>Đã bán {{ $suat->ve_da_ban }}/{{ $sucChua }}</small></div></div>
                    </article>
                @empty
                    @include('staff.quan_ly._empty', ['message' => 'Chưa có suất chiếu hôm nay trong chi nhánh.', 'hint' => 'Thêm suất chiếu để bắt đầu lập lịch cho hôm nay.'])
                @endforelse
            </div>
            <footer class="mgr-overview-panel-foot"><span>{{ $suatChieusHomNay->count() }} suất chiếu trong ngày</span><a class="mgr-overview-text-link" href="{{ route('staff.quanly.suatchieu.index') }}">Xem lịch chiếu <span aria-hidden="true">→</span></a></footer>
        </section>
    </div>

    <section class="mgr-overview-panel" aria-labelledby="mgr-recent">
        <header class="mgr-overview-panel-head">
            <div class="mgr-overview-panel-title"><span class="mgr-overview-panel-icon">@include('admin.partials.icon', ['name' => 'receipt'])</span><div><h2 id="mgr-recent">Hoạt động gần đây</h2><p>5 hoạt động mới nhất trong chi nhánh</p></div></div>
            <a class="mgr-overview-text-link" href="{{ route('staff.quanly.lichsu') }}">Lịch sử thay đổi <span aria-hidden="true">→</span></a>
        </header>
        <ul class="mgr-overview-activity">
            @forelse ($hoatDongGanDay as $hoatDong)
                <li><span class="mgr-overview-event-icon">@include('admin.partials.icon', ['name' => $hoatDong['loai'] === 'Truy cập' ? 'users' : 'edit'])</span><div class="mgr-overview-event-body"><strong>{{ $hoatDong['nguoi'] }}</strong><p>{{ $hoatDong['mo_ta'] }}</p></div><time datetime="{{ $hoatDong['thoi_gian']->toIso8601String() }}">{{ $hoatDong['thoi_gian']->format('H:i') }}<small>{{ $hoatDong['thoi_gian']->format('d/m/Y') }}</small></time><a class="mgr-overview-event-link" href="{{ $hoatDong['url'] }}">{{ $hoatDong['loai'] }} <span aria-hidden="true">↗</span></a></li>
            @empty
                <li>@include('staff.quan_ly._empty', ['message' => 'Chưa có hoạt động gần đây.', 'hint' => 'Các thay đổi và lượt truy cập mới sẽ được hiển thị ở đây.'])</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
