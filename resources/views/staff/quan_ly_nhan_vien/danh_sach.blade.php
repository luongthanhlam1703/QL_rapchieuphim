@extends('layouts.staff')

@section('tieu_de', 'Quản lý nhân viên chi nhánh')

@section('noi_dung')
    @include('staff.quan_ly._menu')

    <div class="panel">
        <span class="mgr-badge" data-tone="info">Nhân sự chi nhánh</span>
        <h2>Danh sách nhân viên trong chi nhánh</h2>
        <p class="muted">Quản lý chi nhánh chỉ được thêm, sửa nhân viên vận hành trong chi nhánh của mình.</p>

        <div class="actions">
            <a class="btn-primary" href="{{ route('staff.quanly.nhanvien.themmoi') }}">+ Thêm nhân viên</a>
        </div>

        <form method="GET" action="{{ route('staff.quanly.nhanvien.danhsach') }}" class="mgr-filterbar">
            <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tên, email, số điện thoại">
            <select name="vai_tro">
                <option value="">Tất cả vai trò</option>
                @foreach ($vaiTros as $key => $label)
                    <option value="{{ $key }}" {{ request('vai_tro') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <select name="trang_thai">
                <option value="">Tất cả trạng thái</option>
                <option value="dang_lam" {{ request('trang_thai') === 'dang_lam' ? 'selected' : '' }}>Đang làm</option>
                <option value="da_nghi" {{ request('trang_thai') === 'da_nghi' ? 'selected' : '' }}>Đã nghỉ</option>
            </select>
            <button class="btn-primary" type="submit">Lọc</button>
            <a href="{{ route('staff.quanly.nhanvien.danhsach') }}">Làm mới</a>
        </form>
    </div>

    <div class="panel">
        <div class="mgr-table-wrap" tabindex="0"><table class="mgr-table">
            <thead>
                <tr>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Ca hôm nay</th>
                    <th>Trạng thái</th>
                    <th>Đăng nhập</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($nhanViens as $nhanVien)
                    <tr>
                        <td>{{ $nhanVien->ho_ten }}<br>{{ $nhanVien->so_dien_thoai }}</td>
                        <td>{{ $nhanVien->email }}</td>
                        <td>{{ $vaiTros[$nhanVien->vai_tro] ?? $nhanVien->vai_tro }}</td>
                        <td>
                            @forelse ($nhanVien->phanCas as $ca)
                                {{ substr($ca->gio_bat_dau, 0, 5) }} - {{ substr($ca->gio_ket_thuc, 0, 5) }}
                                ({{ ['di_lam' => 'Đi làm', 'nghi' => 'Nghỉ', 'co_phep' => 'Có phép'][$ca->trang_thai] ?? $ca->trang_thai }})<br>
                            @empty
                                Chưa xếp ca
                            @endforelse
                        </td>
                        <td><span class="mgr-badge" data-tone="{{ $nhanVien->trang_thai === 'dang_lam' ? 'ok' : 'info' }}">{{ $nhanVien->trang_thai === 'dang_lam' ? 'Đang làm' : 'Đã nghỉ' }}</span></td>
                        <td>
                            @include('staff.partials.trang_thai_dang_nhap', ['nhanVien' => $nhanVien])
                        </td>
                        <td>
                            <a href="{{ route('staff.quanly.nhanvien.sua', $nhanVien) }}">Sửa</a>
                            <a href="{{ route('staff.quanly.nhatky', ['nhan_vien_id' => $nhanVien->id]) }}">Nhật ký</a>
                            <form method="POST" action="{{ route('staff.quanly.nhanvien.doitrangthai', $nhanVien) }}" class="mgr-inline-form" onsubmit="return confirm('Đổi trạng thái nhân viên này?')">
                                @csrf
                                @method('PATCH')
                                <button type="submit">{{ $nhanVien->trang_thai === 'dang_lam' ? 'Cho nghỉ' : 'Cho làm lại' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">@include('staff.quan_ly._empty', ['message' => 'Chưa có nhân viên phù hợp.'])</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $nhanViens->links(auth('staff')->user()?->vai_tro === 'quan_ly' ? 'admin.partials.pagination' : null) }}
    </div>
@endsection
