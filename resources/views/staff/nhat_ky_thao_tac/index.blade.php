@extends('layouts.manager')

@section('tieu_de', 'Lịch sử thay đổi')

@section('noi_dung')
    @include('staff.quan_ly._menu')
    <div class="panel">
        <h2>Lịch sử thay đổi</h2>
        <p class="muted">Theo dõi phân ca, duyệt yêu cầu và hồ sơ nhân viên trong chi nhánh.</p>
        <form method="GET" action="{{ route('staff.quanly.lichsu') }}" class="mgr-filterbar">
            <label>Nhóm hành động
                <select name="nhom">
                    <option value="">Tất cả hành động</option>
                    @foreach (['phan_ca' => 'Phân ca', 'yeu_cau_ca' => 'Yêu cầu ca', 'nhan_vien' => 'Nhân viên'] as $key => $label)
                        <option value="{{ $key }}" @selected(request('nhom') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Nhân viên liên quan
                <select name="nhan_vien_id">
                    <option value="">Tất cả nhân viên</option>
                    @foreach ($nhanViens as $nhanVien)
                        <option value="{{ $nhanVien->id }}" @selected((int) request('nhan_vien_id') === $nhanVien->id)>{{ $nhanVien->ho_ten }}</option>
                    @endforeach
                </select>
            </label>
            <label>Từ ngày <input type="date" name="tu_ngay" value="{{ request('tu_ngay') }}"></label>
            <label>Đến ngày <input type="date" name="den_ngay" value="{{ request('den_ngay') }}"></label>
            <button class="btn-primary" type="submit">Lọc</button>
            <a href="{{ route('staff.quanly.lichsu') }}">Làm mới</a>
        </form>
    </div>
    <div class="panel" >
        <div class="mgr-table-wrap" tabindex="0"><table class="mgr-table">
            <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Hành động</th><th>Tóm tắt</th><th>Chi tiết</th></tr></thead>
            <tbody>
                @forelse ($nhatKys as $nhatKy)
                    <tr>
                        <td>{{ $nhatKy->created_at->format('H:i:s d/m/Y') }}</td>
                        <td>{{ $nhatKy->nguoiThucHien?->ho_ten ?? 'Không còn tài khoản' }}</td>
                        <td>{{ $hanhDongs[$nhatKy->hanh_dong] ?? 'Thao tác' }}</td>
                        <td>{{ $nhatKy->tom_tat }}</td>
                        <td>
                            <details>
                                <summary>Xem chi tiết</summary>
                                <ul>
                                    @forelse ($nhatKy->chi_tiet as $dong)
                                        <li><strong>{{ $dong['nhan'] }}:</strong> {{ $dong['truoc'] }} → {{ $dong['sau'] }}</li>
                                    @empty
                                        <li>Không có thay đổi ở các trường thông tin. Xem tóm tắt thao tác.</li>
                                    @endforelse
                                </ul>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">@include('staff.quan_ly._empty', ['message' => 'Chưa có lịch sử thay đổi phù hợp.'])</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $nhatKys->links('admin.partials.pagination') }}
    </div>
@endsection
