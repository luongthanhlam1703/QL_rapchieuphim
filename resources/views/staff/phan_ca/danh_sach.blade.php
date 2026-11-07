@extends('layouts.staff')

@section('tieu_de', 'Phân ca nhân viên')

@section('noi_dung')
    @include('staff.quan_ly._menu')
    @php
        $vaiTroHienThi = [
            'thu_ngan' => 'Thu ngân',
            'nhan_vien_ban_ve' => 'Nhân viên bán vé',
            'nhan_vien_dich_vu' => 'Nhân viên dịch vụ',
            'nhan_vien_soat_ve' => 'Nhân viên soát vé',
            'ky_thuat_vien' => 'Kỹ thuật viên',
        ];
    @endphp

    <div class="panel">
        <span class="badge">Quản lý ca làm</span>
        <h2>Lịch phân ca trong chi nhánh</h2>
        <form method="GET" action="{{ route('staff.quanly.phanca.danhsach') }}" class="actions">
            <input type="date" name="ngay" value="{{ $ngay }}">
            <button class="btn-primary" type="submit">Xem ngày</button>
            <a class="btn-primary" href="{{ route('staff.quanly.phanca.themmoi') }}">+ Thêm ca</a>
        </form>
    </div>

    <div class="grid">
        <div class="task"><h3>Đi làm</h3><p>{{ $tongHop['di_lam'] }} ca</p></div>
        <div class="task"><h3>Nghỉ</h3><p>{{ $tongHop['nghi'] }} ca</p></div>
        <div class="task"><h3>Có phép</h3><p>{{ $tongHop['co_phep'] }} ca</p></div>
    </div>

    <details class="panel hr-collapsible">
        <summary>Nhân viên chưa có ca ngày này <span class="badge">{{ $nhanVienChuaCoCa->count() }}</span></summary>
        <table>
            <thead><tr><th>Nhân viên</th><th>Vai trò</th></tr></thead>
            <tbody>
                @forelse ($nhanVienChuaCoCa as $nhanVien)
                    <tr>
                        <td>{{ $nhanVien->ho_ten }}<br>{{ $nhanVien->email }}</td>
                        <td>{{ $vaiTroHienThi[$nhanVien->vai_tro] ?? $nhanVien->vai_tro }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2">Tất cả nhân viên đang làm đã có ca trong ngày này.</td></tr>
                @endforelse
            </tbody>
        </table>
    </details>

    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Nhân viên</th>
                    <th>Vai trò</th>
                    <th>Thời gian</th>
                    <th>Trạng thái</th>
                    <th>Ghi chú</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($phanCas as $phanCa)
                    <tr>
                        <td>{{ $phanCa->nhanVien->ho_ten }}<br>{{ $phanCa->nhanVien->email }}</td>
                        <td>{{ $vaiTroHienThi[$phanCa->nhanVien->vai_tro] ?? $phanCa->nhanVien->vai_tro }}</td>
                        <td>{{ substr($phanCa->gio_bat_dau, 0, 5) }} - {{ substr($phanCa->gio_ket_thuc, 0, 5) }}</td>
                        <td>{{ ['di_lam' => 'Đi làm', 'nghi' => 'Nghỉ', 'co_phep' => 'Có phép'][$phanCa->trang_thai] ?? $phanCa->trang_thai }}</td>
                        <td>{{ $phanCa->ghi_chu }}</td>
                        <td>
                            @if($phanCa->bat_dau_thuc_te)
                            <span class="badge">{{ $phanCa->tinhTrang() }}</span>
                            @else
                            <a href="{{ route('staff.quanly.phanca.sua', $phanCa) }}">Sửa</a>
                            <form method="POST" action="{{ route('staff.quanly.phanca.xoa', $phanCa) }}" style="display:inline" onsubmit="return confirm('Xóa ca làm này?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn-danger" type="submit">Xóa</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Chưa có ca làm trong ngày này.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $phanCas->links(auth('staff')->user()?->vai_tro === 'quan_ly' ? 'admin.partials.pagination' : null) }}
    </div>
@endsection
