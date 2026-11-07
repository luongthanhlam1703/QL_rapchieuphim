@extends('layouts.staff')

@section('tieu_de', 'Kỹ thuật viên')

@section('noi_dung')
    @php
        $nhanTrangThai = [
            'moi' => 'Chờ Quản lý xác nhận',
            'dang_xu_ly' => 'Đang tạm dừng - đang sửa',
            'da_sua' => 'Chờ Quản lý xác nhận mở lại',
            'hoan_tat' => 'Đã hoàn tất',
            'tu_choi' => 'Bị từ chối',
        ];
        $nhanMucDo = ['nhe' => 'Nhẹ', 'vua' => 'Vừa', 'nang' => 'Nặng'];
    @endphp

    <div class="panel">
        <span class="badge">Bảo trì phòng chiếu</span>
        <h2>Danh sách sự cố kỹ thuật</h2>
        <p class="muted">Kỹ thuật viên báo lỗi, theo dõi trạng thái và báo đã sửa xong sau khi Quản lý tạm dừng phòng.</p>

        @if ($thongKeCaNhan)
            <form method="GET" action="{{ route('staff.ky_thuat') }}" class="actions">
                @if ($tuKhoa)
                    <input type="hidden" name="q" value="{{ $tuKhoa }}">
                @endif
                <input type="hidden" name="trang_thai" value="{{ $trangThai }}">
                <label for="tech-stat-date"><strong>Hôm nay của tôi</strong></label>
                <input id="tech-stat-date" type="date" name="ngay_thong_ke" value="{{ $ngayThongKe }}">
                <button type="submit">Xem</button>
            </form>
            <div class="work-stats">
                <div class="work-stat"><strong>{{ $thongKeCaNhan['so_bao_loi'] }}</strong><span>Báo lỗi đã tạo</span></div>
                <div class="work-stat"><strong>{{ $thongKeCaNhan['so_da_sua'] }}</strong><span>Báo lỗi đã sửa xong</span></div>
            </div>
        @endif

        <form method="GET" action="{{ route('staff.ky_thuat') }}" class="actions">
            <input type="hidden" name="ngay_thong_ke" value="{{ $ngayThongKe }}">
            <input type="text" name="q" value="{{ $tuKhoa }}" placeholder="Phòng, ghế, nội dung lỗi">
            <select name="trang_thai">
                <option value="dang_mo" {{ $trangThai === 'dang_mo' ? 'selected' : '' }}>Đang mở</option>
                <option value="moi" {{ $trangThai === 'moi' ? 'selected' : '' }}>Chờ Quản lý xác nhận</option>
                <option value="dang_xu_ly" {{ $trangThai === 'dang_xu_ly' ? 'selected' : '' }}>Đang tạm dừng - đang sửa</option>
                <option value="da_sua" {{ $trangThai === 'da_sua' ? 'selected' : '' }}>Chờ mở lại</option>
                <option value="hoan_tat" {{ $trangThai === 'hoan_tat' ? 'selected' : '' }}>Đã hoàn tất</option>
                <option value="tu_choi" {{ $trangThai === 'tu_choi' ? 'selected' : '' }}>Bị từ chối</option>
                <option value="tat_ca" {{ $trangThai === 'tat_ca' ? 'selected' : '' }}>Tất cả</option>
            </select>
            <button class="btn-primary" type="submit">Lọc</button>
            <a href="{{ route('staff.ky_thuat') }}">Làm mới</a>
            <a class="btn-primary" href="{{ route('staff.kythuat.tao') }}">Báo lỗi mới</a>
        </form>
    </div>

    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Sự cố</th>
                    <th>Chi nhánh/Phòng</th>
                    <th>Ghế</th>
                    <th>Mức độ</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($baoTris as $baoTri)
                    <tr>
                        <td>
                            <strong>{{ $baoTri->tieu_de }}</strong><br>
                            <span class="muted">{{ $baoTri->mo_ta }}</span>
                        </td>
                        <td>{{ $baoTri->phongChieu->chiNhanh->ten_chi_nhanh }}<br>{{ $baoTri->phongChieu->ten_phong }}</td>
                        <td>{{ $baoTri->ghe?->ky_hieu_ghe ?? 'Toàn phòng' }}</td>
                        <td>{{ $nhanMucDo[$baoTri->muc_do] ?? $baoTri->muc_do }}</td>
                        <td>
                            {{ $nhanTrangThai[$baoTri->trang_thai] ?? $baoTri->trang_thai }}
                            @if ($baoTri->trang_thai === 'tu_choi' && $baoTri->ly_do_tu_choi)
                                <br><span class="muted">Lý do: {{ $baoTri->ly_do_tu_choi }}</span>
                            @endif
                            @if ($baoTri->nhanVienXuLy)
                                <br>Xử lý: {{ $baoTri->nhanVienXuLy->ho_ten }}
                            @endif
                            @if ($baoTri->thoi_gian_hoan_tat)
                                <br>{{ $baoTri->thoi_gian_hoan_tat->format('d/m/Y H:i') }}
                            @endif
                        </td>
                        <td>
                            @if ($baoTri->trang_thai === 'dang_xu_ly')
                                <form method="POST" action="{{ route('staff.kythuat.trangthai', $baoTri) }}" class="actions" onsubmit="return confirm('Báo sự cố này đã sửa xong?')">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="trang_thai" value="da_sua">
                                    <button type="submit">Báo đã sửa xong</button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Chưa có sự cố phù hợp.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $baoTris->links() }}
    </div>
@endsection
