@extends('layouts.staff')

@section('tieu_de', $phanCa->exists ? 'Sửa ca làm' : 'Thêm ca làm')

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

    <form method="POST" action="{{ $action }}" class="panel manager-form">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="form-heading form-wide"><h2>{{ $phanCa->exists ? 'Cập nhật ca làm việc' : 'Phân ca cho nhân viên' }}</h2><p class="muted">Chọn nhân viên và thời gian làm việc. Nhân viên sẽ nhận thông báo khi lưu lịch ca.</p></div>

        <div>
            <label for="nhan_vien_id">Nhân viên</label><br>
            <select id="nhan_vien_id" name="nhan_vien_id" required>
                <option value="">Chọn nhân viên</option>
                @foreach ($nhanViens as $nhanVien)
                    <option value="{{ $nhanVien->id }}" {{ old('nhan_vien_id', $phanCa->nhan_vien_id) == $nhanVien->id ? 'selected' : '' }}>
                        {{ $nhanVien->ho_ten }} - {{ $vaiTroHienThi[$nhanVien->vai_tro] ?? $nhanVien->vai_tro }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="ngay_lam">Ngày làm</label><br>
            <input id="ngay_lam" type="date" name="ngay_lam" value="{{ old('ngay_lam', optional($phanCa->ngay_lam)->format('Y-m-d') ?: now()->toDateString()) }}" required>
        </div>

        @include('staff.phan_ca._time_select', ['name' => 'gio_bat_dau', 'label' => 'Giờ bắt đầu', 'default' => substr($phanCa->gio_bat_dau ?? '', 0, 5) ?: '08:00'])
        @include('staff.phan_ca._time_select', ['name' => 'gio_ket_thuc', 'label' => 'Giờ kết thúc', 'default' => substr($phanCa->gio_ket_thuc ?? '', 0, 5) ?: '16:00'])

        <div>
            <label for="trang_thai">Trạng thái</label><br>
            <select id="trang_thai" name="trang_thai" required>
                <option value="di_lam" {{ old('trang_thai', $phanCa->trang_thai ?: 'di_lam') === 'di_lam' ? 'selected' : '' }}>Đi làm</option>
                <option value="nghi" {{ old('trang_thai', $phanCa->trang_thai) === 'nghi' ? 'selected' : '' }}>Nghỉ</option>
                <option value="co_phep" {{ old('trang_thai', $phanCa->trang_thai) === 'co_phep' ? 'selected' : '' }}>Có phép</option>
            </select>
        </div>

        <div class="form-wide">
            <label for="ghi_chu">Ghi chú</label><br>
            <textarea id="ghi_chu" name="ghi_chu" rows="3">{{ old('ghi_chu', $phanCa->ghi_chu) }}</textarea>
        </div>

        <div class="actions">
            <button class="btn-primary" type="submit">Lưu ca</button>
            <a href="{{ route('staff.quanly.phanca.danhsach') }}">Quay lại</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-shift-time-select]').forEach(group => {
        const sync = () => {
            group.querySelector('input[type="hidden"]').value =
                group.querySelector('[data-hour]').value + ':' + group.querySelector('[data-minute]').value;
        };
        group.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
