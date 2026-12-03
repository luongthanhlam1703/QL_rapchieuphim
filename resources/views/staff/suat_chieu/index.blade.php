@extends('layouts.manager')
@section('tieu_de', 'Suất chiếu chi nhánh')
@section('noi_dung')
    <div class="mgr-card-heading">
        <p class="muted">Xem lịch chiếu và thêm suất vào các phòng hiện có của chi nhánh.</p>
        <div class="actions">
            <a class="btn" href="{{ route('staff.quanly.saochep.xem', ['loai' => 'suat-chieu']) }}">Sao chép suất chiếu</a>
            <a class="btn btn-primary" href="{{ route('staff.quanly.suatchieu.themmoi', ['ngay_chieu' => $ngayChieu]) }}">+ Thêm suất chiếu</a>
        </div>
    </div>
    <section class="mgr-card">
        <form method="GET" action="{{ route('staff.quanly.suatchieu.index') }}" class="mgr-filterbar">
            <label for="ngay_chieu">Ngày chiếu<input type="date" id="ngay_chieu" name="ngay_chieu" value="{{ $ngayChieu }}" required></label>
            <label for="phong_chieu_id">Phòng chiếu
                <select id="phong_chieu_id" name="phong_chieu_id">
                    <option value="">Tất cả phòng</option>
                    @foreach ($phongChieus as $phong)
                        <option value="{{ $phong->id }}" @selected((int) request('phong_chieu_id') === $phong->id)>{{ $phong->ten_phong }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn-primary" type="submit">Xem lịch</button>
            <a href="{{ route('staff.quanly.suatchieu.index') }}">Hôm nay</a>
        </form>
        <div class="mgr-table-wrap" tabindex="0" role="region" aria-label="Lịch chiếu chi nhánh">
            <table class="mgr-table">
                <thead><tr><th>Phim</th><th>Phòng</th><th>Giờ chiếu</th><th>Định dạng / Ngôn ngữ</th><th class="mgr-number">Giá ghế thường</th><th class="mgr-number">Giá ghế đôi</th></tr></thead>
                <tbody>
                    @forelse ($suatChieus as $suat)
                        <tr>
                            <td><strong>{{ $suat->phim?->ten_phim }}</strong></td>
                            <td>{{ $suat->phongChieu?->ten_phong }}</td>
                            <td>{{ substr($suat->gio_bat_dau, 0, 5) }}–{{ substr($suat->gio_ket_thuc, 0, 5) }}</td>
                            <td>{{ $suat->dinh_dang ?: '2D' }}<br>{{ $suat->ngon_ngu_hien_thi ?: 'Phụ đề Việt' }}</td>
                            <td class="mgr-number">{{ number_format($suat->gia_ve_goc, 0, ',', '.') }} ₫</td>
                            <td class="mgr-number">{{ number_format($suat->gia_ve_doi, 0, ',', '.') }} ₫</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">@include('staff.quan_ly._empty', ['message' => 'Chưa có suất chiếu phù hợp.', 'hint' => 'Chọn ngày khác hoặc bấm Thêm suất chiếu để lập lịch.'])</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $suatChieus->links('admin.partials.pagination') }}
    </section>
    @if ($lichBaoPhong->isNotEmpty())
        <section class="mgr-card">
            <h2>Lịch bao phòng</h2>
            <div class="mgr-table-wrap">
                <table class="mgr-table">
                    <thead><tr><th>Mã đơn</th><th>Phòng</th><th>Giờ sử dụng</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                        @foreach ($lichBaoPhong as $don)
                            <tr>
                                <td><a href="{{ route('staff.quanly.baophong.show', $don) }}">{{ $don->ma_don }}</a></td>
                                <td>{{ $don->phongChieu->ten_phong }}</td>
                                <td>{{ $don->bat_dau->format('H:i') }}–{{ $don->ket_thuc->format('H:i') }}</td>
                                <td>{{ $don->trangThaiHienThi() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
