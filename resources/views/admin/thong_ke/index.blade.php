@extends('layouts.admin')

@section('title', 'Thống kê Admin')
@section('page_title', 'Thống kê toàn hệ thống')

@push('styles')
<style>
    .stats-admin { width: min(1180px, 100%); margin: 0 auto; }
    .stats-filter {
        display: grid;
        grid-template-columns: repeat(5, minmax(140px, 1fr));
        gap: 10px;
        margin-bottom: 18px;
    }
    .stats-filter input,
    .stats-filter select {
        width: 100%;
        padding: 8px 10px;
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    .stat-card {
        min-height: 116px;
        padding: 16px;
        border: 1px solid var(--line);
        border-radius: var(--radius);
        background: var(--panel-bg);
        box-shadow: var(--shadow);
    }
    .stat-card h3 {
        margin: 0 0 10px;
        color: #64748b;
        font-size: 12px;
        font-weight: 900;
        text-transform: uppercase;
    }
    .stat-card p {
        margin: 0;
        color: var(--text);
        font-size: 22px;
        font-weight: 900;
        line-height: 1.25;
    }
    .stat-card small {
        display: block;
        margin-top: 8px;
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.4;
    }
    .stats-panel {
        margin-bottom: 18px;
        padding: 18px;
        border: 1px solid var(--line);
        border-radius: var(--radius);
        background: var(--panel-bg);
        box-shadow: var(--shadow);
    }
    .stats-panel h3 {
        margin: 0 0 14px;
        font-size: 16px;
        font-weight: 900;
    }
    .stats-two-col {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }
    .money { white-space: nowrap; }
    .empty-state {
        padding: 18px;
        border: 1px dashed #cbd5e1;
        border-radius: var(--radius);
        color: #64748b;
        font-weight: 800;
        text-align: center;
    }
    .bar-cell {
        min-width: 170px;
    }
    .bar-track {
        position: relative;
        height: 10px;
        overflow: hidden;
        border-radius: 999px;
        background: #e5e7eb;
    }
    .bar-fill {
        height: 100%;
        border-radius: inherit;
        background: #f5b301;
    }
    @media (max-width: 1000px) {
        .stats-filter,
        .stats-grid,
        .stats-two-col {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 640px) {
        .stats-filter,
        .stats-grid,
        .stats-two-col {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
@php
    $vnd = fn ($soTien) => number_format((int) $soTien, 0, ',', '.') . ' đ';
    $maxChiNhanh = max(1, (int) $doanhThuTheoChiNhanh->max('doanh_thu'));
    $maxPhim = max(1, (int) $doanhThuTheoPhim->max('doanh_thu'));
    $maxNgay = max(1, (int) $doanhThuTheoNgay->max('doanh_thu'));
    $maxThang = max(1, (int) $doanhThuTheoThang->max('doanh_thu'));
    $maxNguon = max(1, (int) $doanhThuTheoNguon->max('doanh_thu'));
    $maxCombo = max(1, (int) $topCombo->max('tong_so_luong'));
    $labelNguon = fn ($nguon) => $nguon === 'truc_tiep' ? 'Tại quầy' : ($nguon === 'online' ? 'Online' : $nguon);
@endphp

<section class="stats-admin">
    <form class="filter-form stats-filter" method="GET" action="{{ route('admin.thongke.index') }}">
        <input type="date" name="tu_ngay" value="{{ $tuNgay }}" aria-label="Từ ngày">
        <input type="date" name="den_ngay" value="{{ $denNgay }}" aria-label="Đến ngày">
        <select name="chi_nhanh_id">
            <option value="">Toàn hệ thống</option>
            @foreach ($chiNhanhs as $chiNhanh)
                <option value="{{ $chiNhanh->id }}" @selected((string) $chiNhanhId === (string) $chiNhanh->id)>
                    {{ $chiNhanh->ten_chi_nhanh }}
                </option>
            @endforeach
        </select>
        <input type="number" name="nam" value="{{ $nam }}" min="2000" max="2100" aria-label="Năm">
        <button class="btn btn-dark" type="submit">Xem thống kê</button>
    </form>

    <div class="stats-grid">
        <div class="stat-card"><h3>Tổng vé</h3><p>{{ number_format($tongQuan['tong_ve']) }}</p><small>Tất cả trạng thái trong khoảng lọc</small></div>
        <div class="stat-card"><h3>Vé đã thanh toán</h3><p>{{ number_format($tongQuan['ve_da_thanh_toan']) }}</p><small>Vé được tính vào doanh thu</small></div>
        <div class="stat-card"><h3>Vé đã hủy</h3><p>{{ number_format($tongQuan['ve_da_huy']) }}</p><small>Gồm vé online và tại quầy</small></div>
        <div class="stat-card"><h3>Vé đã soát</h3><p>{{ number_format($tongQuan['ve_da_soat']) }}</p><small>Vé đã vào rạp</small></div>
        <div class="stat-card"><h3>Doanh thu</h3><p>{{ $vnd($tongQuan['doanh_thu']) }}</p><small>Không bao gồm vé online đã hủy chờ hoàn tiền</small></div>
        <div class="stat-card"><h3>Tổng giảm giá đã cho</h3><p>{{ $vnd($tongGiamGia) }}</p><small>Gom theo từng đơn để tránh tính trùng</small></div>
        <div class="stat-card"><h3>Đang chờ hoàn tiền</h3><p>{{ number_format($tienChoHoanTra['so_ve']) }} vé / {{ $vnd($tienChoHoanTra['so_tien']) }}</p><small>Vé online đã thanh toán rồi bị hủy, chưa tự động hoàn tiền</small></div>
        <div class="stat-card"><h3>Nhân viên đang làm</h3><p>{{ number_format($tongQuan['nhan_vien_dang_lam']) }}/{{ number_format($tongQuan['so_nhan_vien']) }}</p><small>{{ $chiNhanhId ? 'Theo chi nhánh đã chọn' : 'Toàn hệ thống' }}</small></div>
    </div>

    @if (! $chiNhanhId)
        <div class="stats-panel">
            <h3>Doanh thu theo chi nhánh</h3>
            <table>
                <thead><tr><th>Chi nhánh</th><th>Vé đã bán</th><th>Doanh thu</th><th>Biểu đồ</th></tr></thead>
                <tbody>
                    @forelse ($doanhThuTheoChiNhanh as $dong)
                        <tr>
                            <td>{{ $dong['ten_chi_nhanh'] }}</td>
                            <td>{{ number_format($dong['ve_da_ban']) }}</td>
                            <td class="money">{{ $vnd($dong['doanh_thu']) }}</td>
                            <td class="bar-cell"><div class="bar-track"><div class="bar-fill" style="width: {{ ((int) $dong['doanh_thu'] / $maxChiNhanh) * 100 }}%"></div></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Chưa có dữ liệu doanh thu chi nhánh.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <div class="stats-two-col">
        <div class="stats-panel">
            <h3>Doanh thu theo ngày</h3>
            <table>
                <thead><tr><th>Ngày</th><th>Vé</th><th>Doanh thu</th><th>Biểu đồ</th></tr></thead>
                <tbody>
                    @forelse ($doanhThuTheoNgay as $dong)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($dong->ngay)->format('d/m/Y') }}</td>
                            <td>{{ number_format($dong->ve_da_ban) }}</td>
                            <td class="money">{{ $vnd($dong->doanh_thu) }}</td>
                            <td class="bar-cell"><div class="bar-track"><div class="bar-fill" style="width: {{ ((int) $dong->doanh_thu / $maxNgay) * 100 }}%"></div></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Chưa có dữ liệu doanh thu theo ngày.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="stats-panel">
            <h3>Doanh thu theo nguồn</h3>
            <table>
                <thead><tr><th>Nguồn</th><th>Vé</th><th>Doanh thu</th><th>Biểu đồ</th></tr></thead>
                <tbody>
                    @forelse ($doanhThuTheoNguon as $dong)
                        <tr>
                            <td>{{ $labelNguon($dong->nguon_dat) }}</td>
                            <td>{{ number_format($dong->ve_da_ban) }}</td>
                            <td class="money">{{ $vnd($dong->doanh_thu) }}</td>
                            <td class="bar-cell"><div class="bar-track"><div class="bar-fill" style="width: {{ ((int) $dong->doanh_thu / $maxNguon) * 100 }}%"></div></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Chưa có dữ liệu doanh thu theo nguồn.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="stats-panel">
        <h3>Doanh thu theo tháng năm {{ $nam }}</h3>
        <table>
            <thead><tr><th>Tháng</th><th>Vé đã bán</th><th>Doanh thu</th><th>Biểu đồ</th></tr></thead>
            <tbody>
                @for ($thang = 1; $thang <= 12; $thang++)
                    @php($dong = $doanhThuTheoThang->get($thang))
                    <tr>
                        <td>Tháng {{ $thang }}</td>
                        <td>{{ number_format($dong?->ve_da_ban ?? 0) }}</td>
                        <td class="money">{{ $vnd($dong?->doanh_thu ?? 0) }}</td>
                        <td class="bar-cell"><div class="bar-track"><div class="bar-fill" style="width: {{ (((int) ($dong?->doanh_thu ?? 0)) / $maxThang) * 100 }}%"></div></div></td>
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>

    <div class="stats-two-col">
        <div class="stats-panel">
            <h3>Doanh thu theo phim</h3>
            <table>
                <thead><tr><th>Phim</th><th>Vé</th><th>Doanh thu</th><th>Biểu đồ</th></tr></thead>
                <tbody>
                    @forelse ($doanhThuTheoPhim as $dong)
                        <tr>
                            <td>{{ $dong['ten_phim'] }}</td>
                            <td>{{ number_format($dong['ve_da_ban']) }}</td>
                            <td class="money">{{ $vnd($dong['doanh_thu']) }}</td>
                            <td class="bar-cell"><div class="bar-track"><div class="bar-fill" style="width: {{ ((int) $dong['doanh_thu'] / $maxPhim) * 100 }}%"></div></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Chưa có dữ liệu doanh thu theo phim.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="stats-panel">
            <h3>Top 5 combo bán chạy</h3>
            <table>
                <thead><tr><th>Combo</th><th>Số lượng</th><th>Doanh thu</th><th>Biểu đồ</th></tr></thead>
                <tbody>
                    @forelse ($topCombo as $dong)
                        <tr>
                            <td>{{ $dong->ten_combo }}</td>
                            <td>{{ number_format($dong->tong_so_luong) }}</td>
                            <td class="money">{{ $vnd($dong->doanh_thu) }}</td>
                            <td class="bar-cell"><div class="bar-track"><div class="bar-fill" style="width: {{ ((int) $dong->tong_so_luong / $maxCombo) * 100 }}%"></div></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Chưa có dữ liệu combo bán chạy.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
