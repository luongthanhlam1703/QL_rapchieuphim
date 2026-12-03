@extends('layouts.staff')
@section('tieu_de', 'Thống kê chi nhánh')
@push('styles')<link rel="stylesheet" href="{{ asset('css/manager-statistics.css') }}?v={{ filemtime(public_path('css/manager-statistics.css')) }}">@endpush
@section('noi_dung')
@php
    $money = fn($value) => number_format($value, 0, ',', '.').' ₫';
    $number = fn($value) => number_format($value, 0, ',', '.');
    $period = \Carbon\Carbon::parse($tuNgay)->format('d/m/Y').' – '.\Carbon\Carbon::parse($denNgay)->format('d/m/Y');
    $movies = collect($doanhThuTheoPhim)->sortByDesc('doanh_thu')->values();
    $movieMax = max(1, (float) $movies->max('doanh_thu'));
    $days = collect($doanhThuTheoNgay)->sortByDesc('ngay')->take(10)->sortBy('ngay')->values();
    $dayMax = max(1, (float) $days->max('doanh_thu'));
    $monthMax = max(1, (float) $doanhThuTheoThang->max('doanh_thu'));
    $sourceTotal = max(1, (float) collect($doanhThuTheoNguon)->sum('doanh_thu'));
    $reports = [
        ['title'=>'Bán vé', 'icon'=>'ticket', 'subtitle'=>'Đơn đặt vé và tình trạng thanh toán', 'count'=>$thongKeBanVeTheoNhanVien->count(), 'metric'=>$number($thongKeBanVeTheoNhanVien->sum('so_don')).' đơn đã tạo', 'headers'=>['Nhân viên','Đơn đã tạo','Vé','Tổng tiền','Đã thanh toán','Đang chờ'], 'rows'=>$thongKeBanVeTheoNhanVien->map(fn($r)=>[$r->ho_ten,$number($r->so_don),$number($r->so_ve),$money($r->tong_tien),$number($r->so_don_da_thanh_toan),$number($r->so_don_cho_thanh_toan)])],
        ['title'=>'Thu ngân', 'icon'=>'receipt', 'subtitle'=>'Đơn đã xác nhận và tiền thực thu', 'count'=>$thongKeThuNganTheoNhanVien->count(), 'metric'=>$money($thongKeThuNganTheoNhanVien->sum('tien_da_thu')).' đã thu', 'headers'=>['Nhân viên','Đơn đã xác nhận','Vé','Tiền đã thu'], 'rows'=>$thongKeThuNganTheoNhanVien->map(fn($r)=>[$r->ho_ten,$number($r->so_don_da_xac_nhan),$number($r->so_ve),$money($r->tien_da_thu)])],
        ['title'=>'Dịch vụ', 'icon'=>'gift', 'subtitle'=>'Combo đã giao cho khách hàng', 'count'=>$thongKeDichVuTheoNhanVien->count(), 'metric'=>$number($thongKeDichVuTheoNhanVien->sum('so_phan')).' phần đã giao', 'headers'=>['Nhân viên','Phần đã giao','Dòng combo','Giá trị combo'], 'rows'=>$thongKeDichVuTheoNhanVien->map(fn($r)=>[$r->ho_ten,$number($r->so_phan),$number($r->so_dong_combo),$money($r->gia_tri)])],
        ['title'=>'Kỹ thuật', 'icon'=>'shield', 'subtitle'=>'Báo lỗi và kết quả sửa chữa', 'count'=>$thongKeKyThuatTheoNhanVien->count(), 'metric'=>$number($thongKeKyThuatTheoNhanVien->sum('so_da_sua')).' báo lỗi đã sửa', 'headers'=>['Nhân viên','Báo lỗi đã tạo','Báo lỗi đã sửa xong'], 'rows'=>$thongKeKyThuatTheoNhanVien->map(fn($r)=>[$r->ho_ten,$number($r->so_bao_loi),$number($r->so_da_sua)])],
        ['title'=>'Soát vé', 'icon'=>'users', 'subtitle'=>'Vé đã kiểm tra tại cửa vào', 'count'=>$thongKeSoatVeTheoNhanVien->count(), 'metric'=>$number($thongKeSoatVeTheoNhanVien->sum('so_ve_da_soat')).' vé đã soát', 'headers'=>['Nhân viên','Vé đã soát'], 'rows'=>$thongKeSoatVeTheoNhanVien->map(fn($r)=>[$r->ho_ten,$number($r->so_ve_da_soat)])],
    ];
@endphp
<div class="branch-statistics">
    <div class="stats-intro"><div><span class="stats-eyebrow">BÁO CÁO VẬN HÀNH</span><h2>Hiệu quả kinh doanh chi nhánh</h2><p>Theo dõi doanh thu, lượng vé và kết quả công việc tại chi nhánh của bạn.</p></div><span class="stats-period">@include('admin.partials.icon',['name'=>'calendar']) {{ $period }}</span></div>
    <form method="GET" action="{{ route('staff.quanly.thongke') }}" class="stats-filter panel">
        <div class="stats-filter-title">@include('admin.partials.icon',['name'=>'calendar'])<strong>Thời gian báo cáo</strong></div>
        <div class="stats-filter-fields mgr-filterbar">
            <label for="stats-from">Từ ngày<input id="stats-from" type="date" name="tu_ngay" value="{{ $tuNgay }}" required></label>
            <label for="stats-to">Đến ngày<input id="stats-to" type="date" name="den_ngay" value="{{ $denNgay }}" required></label>
            <label for="stats-year">Năm biểu đồ tháng<input id="stats-year" type="number" name="nam" value="{{ $nam }}" min="2000" max="2100" required></label>
            <div class="stats-filter-actions"><button class="btn-primary" type="submit">Áp dụng</button><a class="btn" href="{{ route('staff.quanly.thongke') }}">Đặt lại</a></div>
        </div>
        <p>Khoảng ngày áp dụng cho tổng quan và báo cáo nhân viên. Biểu đồ tháng sử dụng riêng năm được chọn.</p>
    </form>
    <div class="stats-kpis">
        <article class="stats-kpi stats-kpi-featured"><div class="stats-kpi-label"><span>Doanh thu chi nhánh</span>@include('admin.partials.icon',['name'=>'chart'])</div><strong>{{ $money($tongQuan['doanh_thu']) }}</strong><small>Từ vé đã thanh toán trong kỳ</small></article>
        <article class="stats-kpi"><div class="stats-kpi-label"><span>Vé đã bán</span>@include('admin.partials.icon',['name'=>'ticket'])</div><strong>{{ $number($tongQuan['ve_da_thanh_toan']) }} <span>vé</span></strong><small>Đã hoàn tất thanh toán</small></article>
        <article class="stats-kpi"><div class="stats-kpi-label"><span>Vé đã soát</span>@include('admin.partials.icon',['name'=>'shield'])</div><strong>{{ $number($tongQuan['ve_da_soat']) }} <span>vé</span></strong><small>Trong số vé thanh toán của kỳ</small></article>
        <article class="stats-kpi"><div class="stats-kpi-label"><span>Nhân viên đang làm</span>@include('admin.partials.icon',['name'=>'users'])</div><strong>{{ $number($tongQuan['nhan_vien_dang_lam']) }} <span>/ {{ $number($tongQuan['so_nhan_vien']) }}</span></strong><small>Trạng thái tài khoản hiện tại</small></article>
    </div>
    <nav class="stats-section-nav" aria-label="Các phần thống kê"><a href="#stats-revenue">Doanh thu trong kỳ</a><a href="#stats-private-bookings">Bao phòng</a><a href="#stats-annual">Tổng quan năm</a><a href="#stats-staff">Kết quả nhân viên</a></nav>
    <section class="panel stats-card" id="stats-private-bookings">
        <header><div><h2>Thu, hoàn và công nợ bao phòng</h2><p>{{ $period }} · Tiền thu và hoàn theo ngày giao dịch. Công nợ theo ngày chiếu của đơn đã xác nhận.</p></div></header>
        @include('staff.dashboard.partials.stats-table', [
            'caption' => 'Số tiền bao phòng',
            'headers' => ['Khoản', 'Số tiền'],
            'rows' => collect([
                ['Tiền cọc đã thu', $money($baoCaoBaoPhong['coc'])],
                ['Tiền tất toán sau cọc', $money($baoCaoBaoPhong['con_lai'])],
                ['Thanh toán toàn bộ ngay', $money($baoCaoBaoPhong['toan_bo'])],
                ['Đã hoàn khi hủy đơn', $money($baoCaoBaoPhong['da_hoan'])],
                ['Hoàn qua đối soát cho giao dịch chưa ghi nhận thu', $money($baoCaoBaoPhong['hoan_qua_doi_soat'])],
                ['Thu ròng của đơn bao phòng', $money($baoCaoBaoPhong['thuc_thu'])],
                ['Còn phải thu · '.$number($baoCaoBaoPhong['so_don_con_phai_thu']).' đơn', $money($baoCaoBaoPhong['con_phai_thu'])],
            ]),
        ])
    </section>
    <div class="stats-section-heading" id="stats-revenue"><div><h2>Doanh thu trong kỳ</h2><p>{{ $period }}</p></div></div>
    <div class="stats-revenue-grid">
        <section class="panel stats-card"><header><div><h3>Doanh thu theo ngày</h3><p>10 ngày có doanh thu gần nhất trong khoảng đã chọn</p></div><span class="mgr-badge" data-tone="info">{{ $doanhThuTheoNgay->count() }} ngày có dữ liệu</span></header>
            <div class="stats-bars">
            @forelse($days as $day)<div class="stats-bar-row"><time datetime="{{ $day->ngay }}">{{ \Carbon\Carbon::parse($day->ngay)->format('d/m') }}</time><progress class="mgr-progress" value="{{ round(100*$day->doanh_thu/$dayMax,2) }}" max="100" aria-label="Tỷ lệ doanh thu"></progress><strong>{{ $money($day->doanh_thu) }}</strong></div>
            @empty<div class="stats-empty mgr-empty">@include('admin.partials.icon',['name'=>'chart'])<strong>Chưa có doanh thu</strong><p>Chọn khoảng thời gian khác để xem dữ liệu.</p></div>@endforelse
            </div>
            <details class="stats-data-details"><summary>Xem bảng dữ liệu theo ngày</summary>@include('staff.dashboard.partials.stats-table',['caption'=>'Doanh thu theo ngày','headers'=>['Ngày','Vé đã bán','Doanh thu'],'rows'=>collect($doanhThuTheoNgay)->map(fn($r)=>[\Carbon\Carbon::parse($r->ngay)->format('d/m/Y'),$number($r->ve_da_ban),$money($r->doanh_thu)])])</details>
        </section>
        <section class="panel stats-card"><header><div><h3>Phim đóng góp doanh thu</h3><p>5 phim có doanh thu cao nhất trong kỳ</p></div>@include('admin.partials.icon',['name'=>'film'])</header>
            <div class="stats-movie-list">@forelse($movies->take(5) as $movie)<div class="stats-movie"><span class="stats-rank">{{ str_pad($loop->iteration,2,'0',STR_PAD_LEFT) }}</span><div><div class="stats-movie-line"><strong>{{ $movie['ten_phim'] }}</strong><b>{{ $money($movie['doanh_thu']) }}</b></div><span class="stats-movie-tickets">{{ $number($movie['ve_da_ban']) }} vé đã bán</span><progress class="mgr-progress" value="{{ round(100*$movie['doanh_thu']/$movieMax,2) }}" max="100" aria-label="Tỷ lệ doanh thu"></progress></div></div>@empty<div class="stats-empty mgr-empty">@include('admin.partials.icon',['name'=>'film'])<strong>Chưa có dữ liệu theo phim</strong><p>Phim có vé đã thanh toán sẽ xuất hiện ở đây.</p></div>@endforelse</div>
            <details class="stats-data-details"><summary>Xem tất cả {{ $movies->count() }} phim</summary>@include('staff.dashboard.partials.stats-table',['caption'=>'Doanh thu theo phim','headers'=>['Phim','Vé đã bán','Doanh thu'],'rows'=>$movies->map(fn($r)=>[$r['ten_phim'],$number($r['ve_da_ban']),$money($r['doanh_thu'])])])</details>
        </section>
    </div>
    <div class="stats-annual-grid" id="stats-annual">
        <section class="panel stats-card"><header><div><h3>Doanh thu theo tháng</h3><p>Toàn bộ 12 tháng của năm {{ $nam }}, không giới hạn theo khoảng ngày phía trên</p></div><span class="mgr-badge" data-tone="info">{{ $nam }}</span></header>
            <figure class="stats-month-chart" aria-label="Doanh thu 12 tháng năm {{ $nam }}"><div class="stats-columns">
            @for($month=1;$month<=12;$month++)@php $row=$doanhThuTheoThang->get($month); $amount=$row?->doanh_thu ?? 0; @endphp
                <div class="stats-month" tabindex="0" role="img" aria-label="Tháng {{ $month }}: {{ $money($amount) }}, {{ $row?->ve_da_ban ?? 0 }} vé"><div class="stats-month-track"><meter class="mgr-month-meter" min="0" max="100" value="{{ round(100*$amount/$monthMax,2) }}" aria-label="Tỷ lệ doanh thu tháng"></meter></div><span class="stats-month-label">T{{ $month }}</span><span class="stats-chart-tooltip">Tháng {{ $month }}: {{ $money($amount) }} · {{ $row?->ve_da_ban ?? 0 }} vé</span></div>
            @endfor
            </div><figcaption>Cột cao nhất: {{ $money($doanhThuTheoThang->max('doanh_thu') ?? 0) }} · Di chuột vào cột hoặc mở bảng để xem số liệu.</figcaption></figure>
            <details class="stats-data-details"><summary>Xem số liệu 12 tháng</summary>@include('staff.dashboard.partials.stats-table',['caption'=>'Doanh thu theo tháng năm '.$nam,'headers'=>['Tháng','Vé đã bán','Doanh thu'],'rows'=>collect(range(1,12))->map(fn($m)=>['Tháng '.$m,$number($doanhThuTheoThang->get($m)?->ve_da_ban ?? 0),$money($doanhThuTheoThang->get($m)?->doanh_thu ?? 0)])])</details>
        </section>
        <section class="panel stats-card"><header><div><h3>Nguồn đặt vé</h3><p>Tỷ trọng doanh thu trong khoảng ngày đã chọn</p></div>@include('admin.partials.icon',['name'=>'receipt'])</header>
            @forelse($doanhThuTheoNguon as $source)<div class="stats-source"><div><strong>{{ ['online'=>'Đặt vé trực tuyến','truc_tiep'=>'Bán tại quầy'][$source->nguon_dat] ?? $source->nguon_dat }}</strong><span>{{ number_format(100*$source->doanh_thu/$sourceTotal,1,',','.') }}%</span></div><progress class="mgr-progress" value="{{ round(100*$source->doanh_thu/$sourceTotal,2) }}" max="100" aria-label="Tỷ lệ doanh thu"></progress><p><span>{{ $number($source->ve_da_ban) }} vé</span><b>{{ $money($source->doanh_thu) }}</b></p></div>
            @empty<div class="stats-empty mgr-empty">@include('admin.partials.icon',['name'=>'ticket'])<strong>Chưa có dữ liệu nguồn đặt</strong><p>Doanh thu được phân theo kênh online và tại quầy.</p></div>@endforelse
        </section>
    </div>
    <section id="stats-staff"><div class="stats-section-heading"><div><h2>Kết quả công việc nhân viên</h2><p>Mở từng nhóm nghiệp vụ để xem chi tiết · {{ $period }}</p></div><a class="btn" href="{{ route('staff.quanly.nhansu') }}">Quản lý nhân sự →</a></div>
        <div class="stats-staff-reports">@foreach($reports as $report)<details class="stats-staff-report" name="staff-report"><summary><span class="stats-report-icon">@include('admin.partials.icon',['name'=>$report['icon']])</span><span class="stats-report-title"><strong>{{ $report['title'] }}</strong><small>{{ $report['subtitle'] }}</small></span><span class="stats-report-metric">{{ $report['metric'] }}</span><span class="stats-report-count">{{ $report['count'] }} nhân viên</span><span class="stats-chevron" aria-hidden="true">⌄</span></summary><div class="stats-report-body">@include('staff.dashboard.partials.stats-table',['caption'=>$report['title'].' theo nhân viên','headers'=>$report['headers'],'rows'=>$report['rows']])</div></details>@endforeach</div>
    </section>
</div>
@endsection
