@extends('layouts.staff')

@section('tieu_de', 'Dashboard Chu rap')

@section('noi_dung')
    <div class="panel">
        <span class="badge">Chi xem</span>
        <h2>Thong ke tong hop</h2>
        <p class="muted">Chu rap xem bao cao tong hop toan he thong, khong thao tac chinh sua du lieu.</p>
        <form method="GET" action="{{ url('/staff/chu') }}" class="actions">
            <input type="date" name="tu_ngay" value="{{ $tuNgay }}">
            <input type="date" name="den_ngay" value="{{ $denNgay }}">
            <input type="number" name="nam" value="{{ $nam }}" min="2000" max="2100">
            <button class="btn-primary" type="submit">Xem thong ke</button>
            <a href="{{ url('/staff/chu') }}">Mac dinh</a>
        </form>
    </div>

    <div class="grid">
        <div class="task"><h3>Doanh thu</h3><p>{{ number_format($tongQuan['doanh_thu'], 0, ',', '.') }} VND</p></div>
        <div class="task"><h3>Ve da ban</h3><p>{{ $tongQuan['ve_da_thanh_toan'] }} ve da thanh toan</p></div>
        <div class="task"><h3>Ve da huy</h3><p>{{ $tongQuan['ve_da_huy'] }} ve</p></div>
        <div class="task"><h3>Nhan vien dang lam</h3><p>{{ $tongQuan['nhan_vien_dang_lam'] }}/{{ $tongQuan['so_nhan_vien'] }} nhan vien</p></div>
    </div>

    <div class="panel">
        <h3>Doanh thu theo chi nhanh</h3>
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
