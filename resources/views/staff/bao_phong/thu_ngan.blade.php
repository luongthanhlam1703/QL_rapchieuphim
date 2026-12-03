@extends('layouts.seller', ['isCashier' => true])
@section('tieu_de', 'Thu tiền bao phòng')
@section('noi_dung')
    <link rel="stylesheet" href="{{ asset('css/bao-phong.css') }}">
    <div class="bao-phong">
        @if ($maDon)<a href="{{ route('staff.thungan.index') }}">Quay lại quét và tra cứu</a>@endif
        @forelse ($dons as $don)
            @php($lenh = $don->thanhToans->firstWhere('da_thu_luc', null))
            <section class="panel">
                <h2>{{ $don->ma_don }} · {{ $don->nguoi_lien_he }}</h2>
                <p>{{ $don->phongChieu?->ten_phong }} · {{ $don->bat_dau?->format('d/m/Y H:i') }} · {{ $don->trangThaiHienThi() }}</p>
                <p>Đã thu <strong>{{ number_format($don->da_thu, 0, ',', '.') }} đ</strong> · Còn phải thu <strong>{{ number_format(in_array($don->trang_thai, ['da_huy','tu_choi'], true) ? 0 : $don->tong_tien - $don->da_thu, 0, ',', '.') }} đ</strong> · Đã hoàn <strong>{{ number_format($don->da_hoan, 0, ',', '.') }} đ</strong></p>
                @if ($maDon)
                    @foreach ($don->thanhToans->whereNotNull('da_thu_luc') as $daThu)
                        <p>{{ $daThu->tenKhoanThu() }} · {{ number_format($daThu->so_tien, 0, ',', '.') }} đ · {{ ['vnpay' => 'VNPAY', 'tien_mat' => 'Tiền mặt', 'chuyen_khoan' => 'Chuyển khoản'][$daThu->phuong_thuc] }}</p>
                    @endforeach
                @endif
                @if ($lenh && ! $lenh->ma_online && app(\App\Services\DatBaoPhongService::class)->duocThu($don))
                <p><strong>{{ $lenh->tenKhoanThu() }} · {{ number_format($lenh->so_tien, 0, ',', '.') }} đ</strong></p>
                <form action="{{ route('staff.thungan.baophong.xacnhan', $don) }}" method="POST">
                    @csrf
                    <input type="hidden" name="lenh_id" value="{{ $lenh->id }}">
                    <div class="bao-phong-grid">
                        <label>Phương thức
                            <select name="phuong_thuc" required>
                                <option value="tien_mat">Tiền mặt</option>
                                <option value="chuyen_khoan">Chuyển khoản đã đối soát</option>
                            </select>
                        </label>
                        <label>Mã giao dịch (khi chuyển khoản)
                            <input name="ma_giao_dich" maxlength="80">
                        </label>
                    </div>
                    <div class="actions"><button class="btn-primary" type="submit">Xác nhận đã nhận tiền</button></div>
                </form>
                @elseif ($lenh?->ma_online)
                    <p>Đang chờ VNPAY hoặc quản lý đối soát. Kiểm tra trạng thái trước khi nhận tiền.</p>
                @endif
            </section>
        @empty
            <section class="panel"><p>{{ $maDon ? 'Không tìm thấy đơn bao phòng trong chi nhánh.' : 'Chưa có lệnh thu tiền bao phòng đang chờ.' }}</p></section>
        @endforelse
        {{ $dons->links() }}
    </div>
@endsection
