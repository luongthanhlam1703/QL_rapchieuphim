@extends($quanLy ? 'layouts.manager' : 'layouts.seller', ['isCashier' => ! $quanLy])
@section('tieu_de', 'Đối chiếu ca thu ngân')
@section('noi_dung')
    @php
        $soTien = fn ($tien) => number_format($tien, 0, ',', '.').' đ';
        $duocGui = ! $quanLy && ! $phieu?->xac_nhan_luc;
    @endphp
    <section class="panel">
        <a href="{{ route($quanLy ? 'staff.quanly.chotca.index' : 'staff.thungan.chotca.index') }}">Quay lại danh sách ca</a>
        <h2>{{ $phanCa->nhanVien?->ho_ten }} · {{ $phanCa->ngay_lam->format('d/m/Y') }}</h2>
        <p>Giờ đối chiếu {{ $phanCa->bat_dau_thuc_te->format('d/m H:i') }}–{{ $phanCa->ket_thuc_thuc_te->min($phanCa->ketThucDuKien())->format('d/m H:i') }}</p>
        @if ($duocGui)
            <form method="POST" action="{{ route('staff.thungan.chotca.gui', $phanCa) }}">
                @csrf
        @endif
        <div class="mgr-table-wrap">
            <table class="mgr-table">
                <thead><tr><th>Khoản</th><th>Theo hệ thống</th><th>Thu ngân khai</th><th>Chênh lệch đã khai</th></tr></thead>
                <tbody>
                    @foreach (\App\Services\ChotCaThuNganService::KHOAN as $khoan => $ten)
                        <tr>
                            <th scope="row">{{ $ten }}</th>
                            <td>{{ $soTien($heThong[$khoan]) }}</td>
                            <td>
                                @if ($duocGui)
                                    <input type="number" min="0" max="999999999999" step="1" name="thuc_te[{{ $khoan }}]" value="{{ old('thuc_te.'.$khoan, $phieu?->so_thuc_te[$khoan]) }}" aria-label="{{ $ten }}" required>
                                @else
                                    {{ $phieu ? $soTien($phieu->so_thuc_te[$khoan]) : '—' }}
                                @endif
                            </td>
                            <td>{{ $phieu ? $soTien($phieu->so_thuc_te[$khoan] - $heThong[$khoan]) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p>Tiền mặt thuần theo hệ thống <strong>{{ $soTien($heThong['tien_mat'] - $heThong['hoan_tien_mat']) }}</strong></p>
        @if ($duocGui)
                <label>Ghi chú thu ngân<textarea name="ghi_chu" maxlength="2000" rows="3">{{ old('ghi_chu', $phieu?->ghi_chu_thu_ngan) }}</textarea></label>
                <div class="actions"><button class="btn-primary" type="submit">Gửi quản lý xác nhận</button></div>
            </form>
        @elseif ($phieu?->ghi_chu_thu_ngan)
            <p>Ghi chú thu ngân · {{ $phieu->ghi_chu_thu_ngan }}</p>
        @endif
        @if ($phieu?->xac_nhan_luc)
            <p>Đã xác nhận lúc {{ $phieu->xac_nhan_luc->format('d/m/Y H:i') }} · {{ $phieu->nguoiXacNhan?->ho_ten }}</p>
            @if ($phieu->ghi_chu_quan_ly)<p>Ghi chú quản lý · {{ $phieu->ghi_chu_quan_ly }}</p>@endif
        @elseif ($quanLy && $phieu)
            <form method="POST" action="{{ route('staff.quanly.chotca.xacnhan', $phanCa) }}">
                @csrf
                <label>Ghi chú quản lý (bắt buộc khi có chênh lệch)<textarea name="ghi_chu" maxlength="2000" rows="3" @required($phieu->so_thuc_te != $heThong)>{{ old('ghi_chu') }}</textarea></label>
                <div class="actions"><button class="btn-primary" type="submit">Xác nhận chốt ca</button></div>
            </form>
        @endif
    </section>
@endsection
