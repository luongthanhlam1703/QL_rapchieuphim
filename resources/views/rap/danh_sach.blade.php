@extends('layouts.user')

@section('tieu_de', 'Rạp phim khu vực Đà Nẵng')

@section('body_class', 'cinemas-page')

@section('noi_dung')
    <div class="cinema-shell content-shell">
        <section class="cinema-list">
            <form class="cinema-search" method="GET" action="{{ url('/rap') }}">
                <span>⌕</span>
                <input type="search" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm rạp tại Đà Nẵng" aria-label="Tìm rạp tại Đà Nẵng">
                <select name="khu_vuc" aria-label="Chọn khu vực" onchange="this.form.submit()">
                    <option value="">Tất cả khu vực</option>
                    @foreach ($khuVucs as $khuVuc)
                        <option value="{{ $khuVuc->slug }}" {{ request('khu_vuc') === $khuVuc->slug ? 'selected' : '' }}>{{ $khuVuc->ten_khu_vuc }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary" type="submit">Tìm rạp</button>
            </form>

            @forelse ($chiNhanhs as $index => $chiNhanh)
                <a class="cinema-row" href="{{ route('lichchieu.danh_sach', ['chi_nhanh_id' => $chiNhanh->id, 'khu_vuc' => $chiNhanh->khuVuc?->slug]) }}">
                    <div class="cinema-logo" aria-hidden="true">CV</div>
                    <div>
                        <h2 class="cinema-name">
                            {{ $chiNhanh->ten_chi_nhanh }}
                            @if ($chiNhanh->trang_thai === 'hoat_dong')
                                <span class="ticket-badge">Đang hoạt động</span>
                            @endif
                        </h2>
                        <p class="cinema-address">{{ $chiNhanh->khuVuc?->ten_khu_vuc ? $chiNhanh->khuVuc->ten_khu_vuc . ' - ' : '' }}{{ $chiNhanh->dia_chi }}</p>
                    </div>
                    <span class="cinema-row-action">Lịch chiếu <span aria-hidden="true">→</span></span>
                </a>
            @empty
                <div class="cinema-row">
                    <div class="cinema-logo">?</div>
                    <div>
                        <h2 class="cinema-name">Chưa tìm thấy rạp</h2>
                        <p class="cinema-address">Thử đổi từ khóa tìm kiếm hoặc quay lại danh sách rạp đầy đủ.</p>
                    </div>
                </div>
            @endforelse
        </section>

        <aside class="coming-box">
            <div class="cinema-experience" aria-hidden="true"><span>CINEVIET<br><small>Hẹn bạn tại rạp</small></span></div>
            <div class="coming-title">Một buổi xem phim trọn vẹn</div>
            <div class="coming-content">
                <p>Tìm rạp gần bạn, chọn một bộ phim hay và tận hưởng thời gian bên những người yêu thương.</p>
                <ol class="cinema-guide"><li>Chọn rạp và ngày bạn muốn đến</li><li>Tìm suất chiếu, chọn ghế yêu thích</li><li>Thanh toán và nhận vé QR</li></ol>
                <a class="btn btn-primary" href="{{ route('lichchieu.danh_sach') }}">Khám phá lịch chiếu →</a>
            </div>
        </aside>
    </div>
@endsection
