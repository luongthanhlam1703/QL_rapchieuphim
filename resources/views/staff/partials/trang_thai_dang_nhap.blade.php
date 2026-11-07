@if ($nhanVien->dangOnline())
    <strong>Đang online</strong>
@elseif (! $nhanVien->dang_nhap_cuoi_luc)
    Chưa từng đăng nhập
@else
    @php $mocRoi = $nhanVien->mocRoiGanNhat(); @endphp
    <strong>Offline</strong>
    @if ($mocRoi)
        <br><span class="muted">Rời {{ $mocRoi->diffForHumans(null, true) }} trước</span>
    @else
        <br><span class="muted">Đăng nhập cuối: {{ $nhanVien->dang_nhap_cuoi_luc->format('H:i d/m') }}</span>
    @endif
@endif
