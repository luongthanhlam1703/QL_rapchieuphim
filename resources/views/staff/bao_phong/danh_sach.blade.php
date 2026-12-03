@extends('layouts.manager')
@section('tieu_de', 'Đơn bao phòng')
@section('noi_dung')
    <section class="panel">
        <form class="mgr-filterbar" method="GET" action="{{ route('staff.quanly.baophong.index') }}">
            <label>Lọc đơn
                <select name="loc">
                    <option value="">Tất cả đơn</option>
                    @foreach (\App\Http\Controllers\Staff\BaoPhongController::BO_LOC as $ma => $ten)
                        <option value="{{ $ma }}" @selected($loc === $ma)>{{ $ten }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn-primary" type="submit">Áp dụng</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Mã đơn</th><th>Người đại diện</th><th>Giờ bắt đầu</th><th>Số khách</th><th>Trạng thái</th></tr></thead>
                <tbody>
                    @forelse ($dons as $don)
                        <tr>
                            <td><a href="{{ route('staff.quanly.baophong.show', $don) }}">{{ $don->ma_don }}</a></td>
                            <td>{{ $don->nguoi_lien_he }}@if ($don->ten_to_chuc)<br>{{ $don->ten_to_chuc }}@endif</td>
                            <td>{{ ($don->bat_dau ?? $don->mong_muon_bat_dau)->format('d/m/Y H:i') }}@if ($don->phongChieu)<br>{{ $don->phongChieu->ten_phong }}@endif</td>
                            <td>{{ $don->so_khach }}</td>
                            <td>
                                {{ $don->trangThaiHienThi() }}
                                @if ($don->can_doi_soat)
                                    <br><strong>Cần đối soát VNPAY</strong>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Chi nhánh chưa có yêu cầu bao phòng.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $dons->links() }}
    </section>
@endsection
