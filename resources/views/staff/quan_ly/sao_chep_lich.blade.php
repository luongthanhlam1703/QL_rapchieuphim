@extends('layouts.manager')
@section('tieu_de', $loai === 'suat-chieu' ? 'Sao chép suất chiếu' : 'Sao chép ca làm')
@section('noi_dung')
<section class="mgr-card">
    <form method="GET" action="{{ route('staff.quanly.saochep.xem', $loai) }}" class="mgr-filterbar">
        <label>Ngày thuộc tuần nguồn<input type="date" name="nguon" value="{{ $nguon->toDateString() }}" required></label>
        <label>Ngày thuộc tuần đích<input type="date" name="dich" value="{{ $dich->toDateString() }}" required></label>
        <label>Ngày sao chép
            <select name="thu">
                <option value="">Cả tuần</option>
                @foreach (['Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy', 'Chủ nhật'] as $ten)
                    <option value="{{ $loop->iteration }}" @selected($thu === $loop->iteration)>{{ $ten }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn-primary">Xem trước</button>
    </form>
</section>
@if (request()->filled('nguon'))
    <section class="mgr-card">
        <h2>Tuần đích {{ $dich->format('d/m/Y') }}–{{ $dich->copy()->addDays(6)->format('d/m/Y') }}</h2>
        @if ($hang->isEmpty())
            <p>Tuần nguồn chưa có lịch phù hợp.</p>
        @else
            <p>Chọn các dòng cần lưu. Có thể chỉnh giờ để xử lý xung đột. Hệ thống kiểm tra lại trước khi lưu cả nhóm.</p>
            <form method="POST" action="{{ route('staff.quanly.saochep.luu', $loai) }}" id="copy-schedule-form">
                @csrf
                <input type="hidden" name="nguon" value="{{ $nguon->toDateString() }}">
                <input type="hidden" name="dich" value="{{ $dich->toDateString() }}">
                <input type="hidden" name="thu" value="{{ $thu ?: '' }}">
                <div class="mgr-table-wrap">
                    <table class="mgr-table">
                        <thead><tr><th>Chọn</th><th>Lịch nguồn</th><th>Ngày đích</th><th>Bắt đầu</th><th>Kết thúc</th><th>Kiểm tra</th></tr></thead>
                        <tbody>
                            @foreach ($hang as $dong)
                                <tr>
                                    <td><input type="checkbox" name="chon[]" value="{{ $dong['id'] }}" aria-label="Chọn {{ $dong['ten'] }} ngày {{ $dong['ngay'] }}" @checked(old('chon') !== null ? in_array($dong['id'], (array) old('chon', [])) : ! $dong['loi'])></td>
                                    <td>{{ $dong['ten'] }}</td>
                                    <td>{{ \Carbon\Carbon::parse($dong['ngay'])->format('d/m/Y') }}</td>
                                    <td><input type="time" name="gio[{{ $dong['id'] }}][bat_dau]" value="{{ old('gio.'.$dong['id'].'.bat_dau', $dong['gio_bat_dau']) }}" aria-label="Giờ bắt đầu"></td>
                                    <td><input type="time" name="gio[{{ $dong['id'] }}][ket_thuc]" value="{{ old('gio.'.$dong['id'].'.ket_thuc', $dong['gio_ket_thuc']) }}" aria-label="Giờ kết thúc"></td>
                                    <td>{{ $dong['loi'] ?? 'Có thể sao chép' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="actions"><button type="submit" class="btn-primary">Lưu các dòng đã chọn</button></div>
            </form>
        @endif
    </section>
@endif
@endsection
