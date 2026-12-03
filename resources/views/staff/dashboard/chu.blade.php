@extends('layouts.staff')

@section('tieu_de', 'Tổng quan chủ rạp')

@section('noi_dung')
    <div class="panel">
        <h2>Báo cáo toàn hệ thống</h2>
        <form method="GET" action="{{ url('/staff/chu') }}" class="actions">
            <label>Từ ngày <input type="date" name="tu_ngay" value="{{ $tuNgay }}"></label>
            <label>Đến ngày <input type="date" name="den_ngay" value="{{ $denNgay }}"></label>
            <label>Năm <input type="number" name="nam" value="{{ $nam }}" min="2000" max="2100"></label>
            <button class="btn-primary" type="submit">Xem thống kê</button>
            <a href="{{ url('/staff/chu') }}">Đặt lại</a>
        </form>
    </div>

    <div class="grid">
        <div class="task"><h3>Doanh thu</h3><p>{{ number_format($tongQuan['doanh_thu'], 0, ',', '.') }} VND</p></div>
        <div class="task"><h3>Ve da ban</h3><p>{{ $tongQuan['ve_da_thanh_toan'] }} ve da thanh toan</p></div>
        <div class="task"><h3>Ve da huy</h3><p>{{ $tongQuan['ve_da_huy'] }} ve</p></div>
        <div class="task"><h3>Nhan vien dang lam</h3><p>{{ $tongQuan['nhan_vien_dang_lam'] }}/{{ $tongQuan['so_nhan_vien'] }} nhan vien</p></div>
    </div>

    <section class="panel">
        <h3>Lấp đầy và bao phòng theo chi nhánh</h3>
        <p class="muted">Tỷ lệ lấp đầy dựa trên số vị trí ghế đã bán của các suất công khai trong kỳ. Tiền bao phòng lọc theo ngày thu hoặc hoàn. Công nợ lọc theo ngày chiếu.</p>
        <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Chi nhánh</th><th>Lấp đầy</th><th>Đã thu bao phòng</th><th>Đã hoàn</th><th>Còn phải thu</th></tr></thead>
                <tbody>
                    @foreach ($baoCaoTheoRap as $dong)
                        <tr>
                            <th scope="row">{{ $dong['rap'] }}</th>
                            <td>{{ $dong['lap_day'] === null ? '—' : number_format($dong['lap_day'], 1, ',', '.').'%' }}</td>
                            <td>{{ number_format($dong['coc'] + $dong['con_lai'] + $dong['toan_bo'], 0, ',', '.') }} đ</td>
                            <td>{{ number_format($dong['da_hoan'] + $dong['hoan_qua_doi_soat'], 0, ',', '.') }} đ</td>
                            <td>{{ number_format($dong['con_phai_thu'], 0, ',', '.') }} đ</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="panel">
        <h3>Doanh thu vé theo chi nhánh</h3>
        <table>
            <tr>
                <th>Chi nhanh</th>
                <th>Ve da ban</th>
                <th>Doanh thu</th>
            </tr>
            @foreach ($doanhThuTheoChiNhanh as $dong)
                <tr>
                    <td>{{ $dong['ten_chi_nhanh'] }}</td>
                    <td>{{ $dong['ve_da_ban'] }}</td>
                    <td>{{ number_format($dong['doanh_thu'], 0, ',', '.') }} VND</td>
                </tr>
            @endforeach
        </table>
    </div>

    <div class="panel">
        <h3>Doanh thu theo ngay</h3>
        <table>
            <tr>
                <th>Ngay</th>
                <th>Ve da ban</th>
                <th>Doanh thu</th>
            </tr>
            @forelse ($doanhThuTheoNgay as $dong)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($dong->ngay)->format('d/m/Y') }}</td>
                    <td>{{ $dong->ve_da_ban }}</td>
                    <td>{{ number_format($dong->doanh_thu, 0, ',', '.') }} VND</td>
                </tr>
            @empty
                <tr><td colspan="3">Chua co du lieu.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="panel">
        <h3>Doanh thu theo thang nam {{ $nam }}</h3>
        <table>
            <tr>
                <th>Thang</th>
                <th>Ve da ban</th>
                <th>Doanh thu</th>
            </tr>
            @for ($thang = 1; $thang <= 12; $thang++)
                @php $dong = $doanhThuTheoThang->get($thang); @endphp
                <tr>
                    <td>Thang {{ $thang }}</td>
                    <td>{{ $dong?->ve_da_ban ?? 0 }}</td>
                    <td>{{ number_format($dong?->doanh_thu ?? 0, 0, ',', '.') }} VND</td>
                </tr>
            @endfor
        </table>
    </div>

    <div class="panel">
        <h3>Doanh thu theo nguon dat</h3>
        <table>
            <tr>
                <th>Nguon</th>
                <th>Ve da ban</th>
                <th>Doanh thu</th>
            </tr>
            @forelse ($doanhThuTheoNguon as $dong)
                <tr>
                    <td>{{ $dong->nguon_dat }}</td>
                    <td>{{ $dong->ve_da_ban }}</td>
                    <td>{{ number_format($dong->doanh_thu, 0, ',', '.') }} VND</td>
                </tr>
            @empty
                <tr><td colspan="3">Chua co du lieu.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="panel">
        <h3>Doanh thu theo phim</h3>
        <table>
            <tr>
                <th>Phim</th>
                <th>Ve da ban</th>
                <th>Doanh thu</th>
            </tr>
            @forelse ($doanhThuTheoPhim as $dong)
                <tr>
                    <td>{{ $dong['ten_phim'] }}</td>
                    <td>{{ $dong['ve_da_ban'] }}</td>
                    <td>{{ number_format($dong['doanh_thu'], 0, ',', '.') }} VND</td>
                </tr>
            @empty
                <tr><td colspan="3">Chua co du lieu.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
