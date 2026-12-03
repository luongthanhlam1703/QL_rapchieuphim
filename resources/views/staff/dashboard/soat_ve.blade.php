@extends('layouts.seller', ['isUsher' => true])
@section('tieu_de', 'Soát vé vào rạp')
@section('noi_dung')
<div class="seller-workspace usher-workspace" id="usher-workspace" data-scan-url="{{ route('staff.soatve.quet') }}" data-list-url="{{ route('staff.soat_ve') }}" data-token="{{ csrf_token() }}">
    <section class="panel usher-scan" aria-labelledby="usher-title">
        <div class="seller-list-heading"><div><h2 id="usher-title">Quét vé và đón đoàn</h2><p class="muted">Quét QR vé lẻ hoặc QR bao phòng của người đại diện để ghi nhận vào rạp.</p></div></div>
        <div class="actions"><button class="btn-primary" id="start-qr-scan" type="button">Bật quét liên tục</button><button id="stop-qr-scan" type="button" disabled>Tắt camera</button></div>
        <div class="qr-scanner" id="qr-scanner" data-scan-event="usher:scan" data-code-label="mã vé" hidden><video id="qr-camera-preview" autoplay muted playsinline aria-label="Camera quét vé vào rạp"></video></div>
        <p id="qr-scan-status" class="qr-scan-status" role="status" aria-live="polite"></p>
        <form id="usher-scan-form" method="POST" action="{{ route('staff.soatve.quet') }}" class="actions seller-filter">
            @csrf
            <label for="usher-code">Mã vé / máy quét USB</label><input id="usher-code" type="text" name="ma_ve" maxlength="60" autocomplete="off" placeholder="Quét mã rồi Enter" required>
            <button class="btn-primary" type="submit">Kiểm tra và vào rạp</button>
        </form>
        <div id="usher-result" class="usher-result" role="status" aria-live="polite" hidden></div>
        <p class="muted">Chỉ nhận QR vào rạp đã thanh toán, đúng chi nhánh và thời gian hiệu lực từ 60 phút trước giờ chiếu đến hết suất.</p>
    </section>
    <section class="panel usher-filter-panel">
        <form id="usher-filters" class="actions seller-filter" method="GET" action="{{ route('staff.soat_ve') }}">
            <label for="usher-date">Ngày chiếu</label><input id="usher-date" type="date" name="ngay" value="{{ $ngay }}" required>
            <label for="usher-show">Suất chiếu tại cửa</label><select id="usher-show" name="suat_chieu_id"><option value="">Tất cả suất</option>@foreach ($suatChieus as $show)<option value="{{ $show->id }}" @selected($suatChieuId === $show->id)>{{ substr($show->gio_bat_dau, 0, 5) }} · {{ $show->phim->ten_phim }} · {{ $show->phongChieu->ten_phong }}</option>@endforeach</select>
            <label for="usher-source">Nguồn vé</label><select id="usher-source" name="nguon"><option value="truc_tiep" @selected($nguon === 'truc_tiep')>Thu ngân / tại quầy</option><option value="online" @selected($nguon === 'online')>Online</option><option value="tat_ca" @selected($nguon === 'tat_ca')>Tất cả nguồn</option></select>
            <input type="hidden" name="trang_thai" value="{{ $trangThai }}"><input type="search" name="q" value="{{ $tuKhoa }}" aria-label="Tìm vé trong danh sách" placeholder="Tên khách, mã đơn, mã vé">
            <button type="submit">Áp dụng</button>
        </form>
        <p class="muted">Ngày và nguồn vé dùng để xem dữ liệu. Chọn suất chiếu tại cửa để chặn quét nhầm suất; mọi vé quét đều được kiểm tra thời gian hiệu lực thực tế.</p>
    </section>
    <p id="usher-data-status" class="muted" role="status" aria-live="polite" hidden></p>
    <div id="usher-data">@include('staff.soat_ve._data')</div>
</div>
@endsection
