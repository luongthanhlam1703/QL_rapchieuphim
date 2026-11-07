@extends('layouts.staff')

@section('tieu_de', 'Tổng quan quản lý chi nhánh')

@section('noi_dung')
    @include('staff.quan_ly._menu')

    <div class="hr-page-heading"><div><h2>Không gian điều hành chi nhánh</h2><p class="muted">Quản lý nhân sự, lịch làm và các việc cần xử lý từ những mục bên dưới.</p></div></div>
    <div class="hr-quick-actions"><a href="{{ route('staff.quanly.nhansu') }}"><strong>Nhân sự hôm nay</strong><span>Ai đang làm, ai chưa bắt đầu ca →</span></a><a href="{{ route('staff.quanly.phanca.tuan') }}"><strong>Lịch làm việc tuần</strong><span>Xem toàn bộ nhân viên và sắp lịch →</span></a><a href="{{ route('staff.quanly.yeucau.index') }}"><strong>Duyệt xin nghỉ / đổi ca</strong><span>Xử lý yêu cầu đang chờ →</span></a></div>

    <div class="panel">
        <span class="badge">Tổng quan hôm nay</span>
        <h2>Điều hành chi nhánh ngày {{ \Carbon\Carbon::parse($homNay)->format('d/m/Y') }}</h2>
        <p class="muted">Các số liệu chỉ tính trong chi nhánh được phân công cho quản lý.</p>
    </div>

    @if ($nhanVienTreCa->isNotEmpty())
        <div class="panel" style="border-color:#f59e0b;background:#fffbeb">
            <h3>Ca chưa ghi nhận bắt đầu</h3>
            <p class="muted">Các ca đi làm đã tới giờ nhưng nhân viên chưa bấm bắt đầu ca. Xem chi tiết tại Nhân sự hôm nay.</p>
            <table>
                <thead>
                    <tr>
                        <th>Nhân viên</th>
                        <th>Vai trò</th>
                        <th>Ca làm</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($nhanVienTreCa as $nhanVien)
                        <tr>
                            <td>{{ $nhanVien->ho_ten }}<br>{{ $nhanVien->email }}</td>
                            <td>{{ $vaiTros[$nhanVien->vai_tro] ?? $nhanVien->vai_tro }}</td>
                            <td>
                                @foreach ($nhanVien->phanCas as $ca)
                                    {{ substr($ca->gio_bat_dau, 0, 5) }} - {{ substr($ca->gio_ket_thuc, 0, 5) }}<br>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="grid">
        <div class="task"><h3>Doanh thu hôm nay</h3><p>{{ number_format($tongQuan['doanh_thu'], 0, ',', '.') }} VND<br>{{ $tongQuan['ve_da_thanh_toan'] }} vé đã bán</p></div>
        <div class="task"><h3>Đơn quầy chờ thanh toán</h3><p>{{ $donQuayChoThanhToan }} đơn</p></div>
        <div class="task"><h3>Vé online cần hoàn tiền</h3><p>{{ $veOnlineCanHoanTien }} vé đã hủy sau thanh toán</p></div>
        <div class="task"><h3>Vé chưa soát</h3><p>{{ $veChuaSoatHomNay }} vé của suất hôm nay</p></div>
        <div class="task"><h3>Combo chờ giao</h3><p>{{ $comboChoGiao }} phần</p></div>
        <div class="task"><h3>Báo lỗi chờ xác nhận</h3><p><a href="{{ route('staff.quanly.baotri.danhsach', ['tab' => 'cho_xac_nhan']) }}">{{ $baoLoiMoi }} sự cố mới</a></p></div>
        <div class="task"><h3>Chờ mở lại</h3><p><a href="{{ route('staff.quanly.baotri.danhsach', ['tab' => 'cho_mo_lai']) }}">{{ $baoLoiChoMoLai }} phòng/sự cố</a></p></div>
    </div>

    <div class="grid">
        <div class="task"><h3>Dịch vụ theo nhân viên</h3><p><a href="{{ route('staff.quanly.thongke') }}">Xem chi tiết trong trang Thống kê</a></p></div>
        <div class="task"><h3>Kỹ thuật viên theo nhân viên</h3><p><a href="{{ route('staff.quanly.thongke') }}">Xem chi tiết trong trang Thống kê</a></p></div>
    </div>

    <div class="panel">
        <style>
            .manager-movie-list { display: grid; gap: 10px; }
            .manager-movie-item { border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; background: #fff; }
            .manager-movie-item summary { display: grid; grid-template-columns: 58px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 10px 12px; cursor: pointer; list-style: none; }
            .manager-movie-item summary::-webkit-details-marker { display: none; }
            .manager-movie-poster { width: 58px; height: 78px; border-radius: 6px; overflow: hidden; background: #111827; color: #fff; display: grid; place-items: center; text-align: center; font-size: 11px; font-weight: 800; }
            .manager-movie-poster img { width: 100%; height: 100%; object-fit: cover; display: block; }
            .manager-movie-title { display: block; margin: 0 0 4px; font-size: 16px; }
            .manager-movie-meta { color: #64748b; font-size: 13px; }
            .manager-movie-count { white-space: nowrap; color: #1d4ed8; font-weight: 800; }
            .manager-showtime-table { border-top: 1px solid #e5e7eb; padding: 0 12px 12px; }
            @media (max-width: 640px) {
                .manager-movie-item summary { grid-template-columns: 48px minmax(0, 1fr); }
                .manager-movie-count { grid-column: 2; }
                .manager-movie-poster { width: 48px; height: 66px; }
            }
        </style>

        <h3>Suất chiếu hôm nay</h3>
        <div class="manager-movie-list">
            @forelse ($suatChieusHomNay->groupBy('phim_id') as $danhSachSuatTheoPhim)
                @php
                    $phim = $danhSachSuatTheoPhim->first()->phim;
                    $tongVeDaBan = $danhSachSuatTheoPhim->sum('ve_da_ban');
                @endphp
                <details class="manager-movie-item">
                    <summary>
                        <span class="manager-movie-poster">
                            @if ($phim?->poster)
                                <img src="{{ $phim->poster }}" alt="{{ $phim->ten_phim }}">
                            @else
                                {{ $phim?->ten_phim ?: 'Phim' }}
                            @endif
                        </span>
                        <span>
                            <strong class="manager-movie-title">{{ $phim?->ten_phim ?: 'Không rõ phim' }}</strong>
                            <span class="manager-movie-meta">{{ $tongVeDaBan }} vé đã bán hôm nay</span>
                        </span>
                        <span class="manager-movie-count">{{ $danhSachSuatTheoPhim->count() }} suất</span>
                    </summary>
                    <div class="manager-showtime-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Phòng</th>
                                    <th>Thời gian</th>
                                    <th>Vé đã bán / Sức chứa</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($danhSachSuatTheoPhim->sortBy('gio_bat_dau') as $suat)
                                    <tr>
                                        <td>{{ $suat->phongChieu?->ten_phong }}</td>
                                        <td>{{ substr($suat->gio_bat_dau, 0, 5) }} - {{ substr($suat->gio_ket_thuc, 0, 5) }}</td>
                                        <td>{{ $suat->ve_da_ban }} / {{ $suat->phongChieu?->ghes_count ?: $suat->phongChieu?->suc_chua }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @empty
                <p class="muted">Chưa có suất chiếu hôm nay trong chi nhánh.</p>
            @endforelse
        </div>
    </div>

    <details class="panel hr-collapsible">
        <summary>Danh sách nhân viên hôm nay <span class="muted">· Xem chi tiết</span></summary>
        <table>
            <thead>
                <tr>
                    <th>Nhân viên</th>
                    <th>Vai trò</th>
                    <th>Ca hôm nay</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($nhanViensHomNay as $nhanVien)
                    <tr>
                        <td>{{ $nhanVien->ho_ten }}<br>{{ $nhanVien->email }}</td>
                        <td>{{ $vaiTros[$nhanVien->vai_tro] ?? $nhanVien->vai_tro }}</td>
                        <td>
                            @forelse ($nhanVien->phanCas as $ca)
                                {{ substr($ca->gio_bat_dau, 0, 5) }} - {{ substr($ca->gio_ket_thuc, 0, 5) }}
                                ({{ ['di_lam' => 'Đi làm', 'nghi' => 'Nghỉ', 'co_phep' => 'Có phép'][$ca->trang_thai] ?? $ca->trang_thai }})<br>
                            @empty
                                Chưa xếp ca
                            @endforelse
                        </td>
                        <td>
                            @include('staff.partials.trang_thai_dang_nhap', ['nhanVien' => $nhanVien])
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Chưa có nhân viên vận hành đang làm trong chi nhánh.</td></tr>
                @endforelse
            </tbody>
        </table>
    </details>
@endsection
