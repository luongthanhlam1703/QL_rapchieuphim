@extends('layouts.seller', ['isService' => true])

@section('tieu_de', 'Tra cứu combo theo mã vé')

@section('noi_dung')
    <div class="seller-workspace service-workspace">
    <div class="panel service-panel">
        <span class="badge warning">Tra cứu combo</span>
        <h2>Nhập mã đơn, mã vé, email hoặc số điện thoại</h2>
        <p class="muted">Ưu tiên mã vé để xác định đúng combo. Tra bằng email/SĐT hiện chỉ hiển thị vé phù hợp mới nhất.</p>
        <form method="GET" action="{{ url('/staff/dich-vu/tra-cuu') }}" class="actions seller-filter">
            <input type="search" aria-label="Mã đơn, mã vé, email hoặc số điện thoại" name="ma_ve" value="{{ request('ma_ve') }}" placeholder="Mã đơn / mã vé / email / số điện thoại">
            <button class="btn-primary" type="submit">Kiểm tra</button>
            <a href="{{ url('/staff/dich-vu') }}">Danh sách combo</a>
        </form>
    </div>

    @if (request('ma_ve') && ! $ve)
        <div class="panel service-panel">
            <h3>Không tìm thấy vé</h3>
            <p class="muted">Kiểm tra lại mã đơn, mã vé, email hoặc số điện thoại đã dùng khi thanh toán. Chỉ tra cứu vé đã thanh toán có combo thuộc chi nhánh của bạn.</p>
        </div>
    @endif

    @if ($ve)
        <div class="panel service-panel">
            <span class="badge success">Đã thanh toán</span>
            <h2>Mã vé: {{ $ve->ma_ve }}</h2>
            <table>
                <tr>
                    <th>Khách</th>
                    <td>
                        {{ $ve->khach_ten ?: $ve->bill_ten_khach ?: $ve->user?->name ?: 'Khách tại quầy' }}
                    </td>
                </tr>
                <tr><th>Phim</th><td>{{ $ve->suatChieu->phim->ten_phim }}</td></tr>
                <tr><th>Phòng / Ghế</th><td>{{ $ve->suatChieu->phongChieu->ten_phong }} - {{ $veList->pluck('ghe.ky_hieu_ghe')->join(', ') }}</td></tr>
                <tr><th>Chi nhánh</th><td>{{ $ve->suatChieu->phongChieu->chiNhanh->ten_chi_nhanh }}</td></tr>
            </table>
        </div>

        <div class="panel service-panel service-preparation">
            <p><strong>{{ $ve->khach_ten ?: $ve->bill_ten_khach ?: 'Khách tại quầy' }}</strong></p>
            <div class="actions service-print-action"><button class="btn-primary" type="button" onclick="window.print()">In phiếu chuẩn bị</button></div>
            <h3>Combo của đơn {{ $ve->ma_dat_ve ?: $ve->ma_ve }}</h3>
            @if ($veList->flatMap(fn ($ticket) => $ticket->veCombos)->isEmpty())
                <p>Vé này không mua combo.</p>
            @elseif ($ve->trang_thai !== 'da_thanh_toan')
                <p class="service-error"><strong>Không giao combo:</strong> Vé chưa thanh toán hoặc đã hủy.</p>
            @endif

            @if ($veList->flatMap(fn ($ticket) => $ticket->veCombos)->isNotEmpty())
                <form method="POST" action="{{ route('staff.dichvu.giaonhieu', $ve) }}">
                    @csrf
                <table>
                    <thead>
                        <tr>
                            <th>Combo</th>
                            <th>Số lượng</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($veList->flatMap(fn ($ticket) => $ticket->veCombos) as $veCombo)
                            <tr>
                                <td>{{ $veCombo->comboDichVu->ten_combo }}</td>
                                <td>{{ $veCombo->so_luong }}</td>
                                <td><span class="badge {{ $veCombo->da_giao ? 'success' : 'warning' }}">{{ $veCombo->da_giao ? 'Đã giao' : (\App\Models\VeCombo::TRANG_THAI_CHUAN_BI[$veCombo->trang_thai_chuan_bi] ?? 'Chưa giao') }}</span></td>
                                <td>
                                    @if ($ve->trang_thai === 'da_thanh_toan' && ! $veCombo->da_giao)
                                        <label><input type="checkbox" name="combo[]" value="{{ $veCombo->id }}"> Chọn giao</label>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                    @if ($veList->flatMap(fn ($ticket) => $ticket->veCombos)->contains('da_giao', false))
                        <button class="btn-primary" type="submit">Xác nhận giao các món đã chọn</button>
                    @endif
                </form>
            @endif
        </div>
    @endif
    </div>
@endsection
