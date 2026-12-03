@extends('layouts.staff')

@section('tieu_de', 'Nhật ký đăng nhập')

@section('noi_dung')
    @include('staff.quan_ly._menu')

    <div class="panel">
        <span class="mgr-badge" data-tone="info">Theo dõi truy cập</span>
        <h2>Nhật ký đăng nhập nhân viên</h2>
        <form method="GET" action="{{ route('staff.quanly.nhatky') }}" class="mgr-filterbar">
            <select name="nhan_vien_id">
                <option value="">Tất cả nhân viên</option>
                @foreach ($nhanViens as $nhanVien)
                    <option value="{{ $nhanVien->id }}" {{ (int) request('nhan_vien_id') === $nhanVien->id ? 'selected' : '' }}>
                        {{ $nhanVien->ho_ten }}
                    </option>
                @endforeach
            </select>
            <select name="ket_qua">
                <option value="">Tất cả kết quả</option>
                @foreach ($ketQuas as $key => $label)
                    <option value="{{ $key }}" {{ request('ket_qua') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="tu_ngay" value="{{ request('tu_ngay') }}">
            <input type="date" name="den_ngay" value="{{ request('den_ngay') }}">
            <button class="btn-primary" type="submit">Lọc</button>
            <a href="{{ route('staff.quanly.nhatky') }}">Làm mới</a>
        </form>
    </div>

    <div class="panel">
        <div class="mgr-table-wrap" tabindex="0"><table class="mgr-table">
            <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>Nhân viên</th>
                    <th>Vai trò</th>
                    <th>Kết quả</th>
                    <th>Lý do</th>
                    <th>IP</th>
                    <th>Trình duyệt</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($nhatKys as $nhatKy)
                    <tr>
                        <td>{{ $nhatKy->created_at?->format('H:i:s d/m/Y') }}</td>
                        <td>{{ $nhatKy->nhanVien?->ho_ten }}<br>{{ $nhatKy->email }}</td>
                        <td>{{ $vaiTros[$nhatKy->nhanVien?->vai_tro] ?? $nhatKy->nhanVien?->vai_tro }}</td>
                        <td><span class="mgr-badge" data-tone="{{ $nhatKy->ket_qua === 'that_bai' ? 'danger' : ($nhatKy->ket_qua === 'thanh_cong' ? 'ok' : 'info') }}">{{ $ketQuas[$nhatKy->ket_qua] ?? $nhatKy->ket_qua }}</span></td>
                        <td>{{ $nhatKy->ly_do ?: '-' }}</td>
                        <td>{{ $nhatKy->ip ?: '-' }}</td>
                        <td title="{{ $nhatKy->user_agent }}">{{ \Illuminate\Support\Str::limit($nhatKy->user_agent ?: '-', 80) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">@include('staff.quan_ly._empty', ['message' => 'Chưa có nhật ký phù hợp.'])</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $nhatKys->links(auth('staff')->user()?->vai_tro === 'quan_ly' ? 'admin.partials.pagination' : null) }}
    </div>
@endsection
