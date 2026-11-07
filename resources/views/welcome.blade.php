@extends('layouts.user')

@section('tieu_de', 'Rạp chiếu phim')
@section('body_class', 'home-page')

@section('noi_dung')
    <svg xmlns="http://www.w3.org/2000/svg" class="home-icon-library" aria-hidden="true">
        <symbol id="home-seats" viewBox="0 0 64 64">
            <g fill="currentColor" stroke="#f5ebd7" stroke-width="2"><rect x="3" y="8" width="17" height="20" rx="4"/><rect x="24" y="8" width="17" height="20" rx="4"/><rect x="45" y="8" width="17" height="20" rx="4"/><rect x="3" y="36" width="17" height="19" rx="4"/><rect x="24" y="36" width="17" height="19" rx="4"/><rect x="45" y="36" width="17" height="19" rx="4"/></g>
            <path d="M3 22h17M24 22h17M45 22h17M3 49h17M24 49h17M45 49h17M7 56v4m9-4v4m12-4v4m9-4v4m12-4v4m9-4v4" stroke="currentColor" stroke-width="3"/>
        </symbol>
        <symbol id="home-combo" viewBox="0 0 64 64">
            <g fill="#e9ca84"><circle cx="12" cy="21" r="7"/><circle cx="20" cy="15" r="8"/><circle cx="29" cy="18" r="8"/><circle cx="35" cy="23" r="6"/></g>
            <path d="M5 25h35l-5 32H10z" fill="#f9edcf"/><path d="m12 25 3 32h7V25m8 0-2 32h7l5-32" fill="currentColor"/>
            <path d="M44 25h16l-3 32H47z" fill="currentColor"/><path d="M42 24h20M51 24l3-17h8" fill="none" stroke="#e9ca84" stroke-width="4" stroke-linejoin="round"/>
        </symbol>
        <symbol id="home-qr" viewBox="0 0 64 64">
            <rect x="13" y="3" width="38" height="58" rx="5" fill="currentColor"/><rect x="17" y="9" width="30" height="43" rx="2" fill="#f9edcf"/><path d="M27 6h10M29 56h6" stroke="#f9edcf" stroke-width="2"/>
            <g fill="none" stroke="currentColor" stroke-width="3"><path d="M22 16h8v8h-8zm12 0h8v8h-8zM22 28h8v8h-8z"/><path d="M35 28v6h7v9h-8v-5h-4v6h-8m18-16h3m-17 13v4"/></g>
        </symbol>
    </svg>
    <section class="hero">
        <div class="hero-inner">
        <div class="hero-copy">
            <h1>Đặt vé xem phim nhanh gọn</h1>
            <p>Chọn phim yêu thích, tìm suất chiếu phù hợp và đặt ghế chỉ trong vài bước.</p>
            <div class="actions">
                <a class="btn btn-primary" href="{{ url('/phim') }}">Xem phim</a>
                @auth
                    <a class="btn" href="{{ url('/ve-cua-toi') }}">Vé của tôi</a>
                @else
                    <a class="btn" href="{{ route('login') }}">Đăng nhập</a>
                    <a class="btn" href="{{ route('register') }}">Đăng ký</a>
                @endauth
            </div>
        </div>
        <div class="hero-box">
            <h2>Quy trình đặt vé</h2>
            <ol class="booking-steps">
                <li><svg aria-hidden="true"><use href="#home-seats"/></svg><span>Bước 1</span><small>Chọn phim, ghế</small></li>
                <li><svg aria-hidden="true"><use href="#home-combo"/></svg><span>Bước 2</span><small>Chọn combo</small></li>
                <li><svg aria-hidden="true"><use href="#home-qr"/></svg><span>Bước 3</span><small>Thanh toán, nhận vé</small></li>
            </ol>
        </div>
        </div>
    </section>

    <div class="feature-grid">
        <div class="feature">
            <svg aria-hidden="true"><use href="#home-seats"/></svg>
            <div>
            <h3>Chọn ghế trực quan</h3>
            <p class="muted">Sơ đồ ghế hiển thị rõ ghế thường, VIP, ghế đôi và ghế đã đặt.</p>
            </div>
        </div>
        <div class="feature">
            <svg aria-hidden="true"><use href="#home-qr"/></svg>
            <div>
            <h3>Vé QR</h3>
            <p class="muted">Sau khi thanh toán thành công, bạn sẽ nhận mã QR để soát vé tại cửa phòng chiếu.</p>
            </div>
        </div>
        <div class="feature">
            <svg aria-hidden="true"><use href="#home-combo"/></svg>
            <div>
            <h3>Combo bắp nước</h3>
            <p class="muted">Đặt thêm combo bắp nước và nhận tại quầy dịch vụ khi đến rạp.</p>
            </div>
        </div>
    </div>

    <div class="section-title">
        <h2>Phim nổi bật</h2>
        <a class="btn" href="{{ url('/phim') }}">Xem tất cả</a>
    </div>

    <div class="movie-grid">
        @forelse ($phimsDangChieu as $phim)
            <article class="movie-card">
                <div class="poster">
                    @if ($phim->poster)
                        <img src="{{ $phim->poster }}" alt="{{ $phim->ten_phim }}" loading="lazy">
                    @else
                        {{ $phim->ten_phim }}
                    @endif
                </div>
                <div class="movie-card-body">
                    <div class="movie-tags">
                        <span class="tag">{{ $phim->trang_thai === 'dang_chieu' ? 'Đang chiếu' : 'Sắp chiếu' }}</span>
                        @foreach ($phim->tags->where('loai', 'the_loai')->take(1) as $tag)
                            <span class="tag genre-tag">{{ $tag->ten_tag }}</span>
                        @endforeach
                    </div>
                    <h3>{{ $phim->ten_phim }}</h3>
                    <p class="muted">{{ $phim->tags->where('loai', 'the_loai')->pluck('ten_tag')->join(', ') ?: 'Chưa phân loại' }} - {{ $phim->thoi_luong }} phút</p>
                    <p>{{ \Illuminate\Support\Str::limit($phim->mo_ta, 90) }}</p>
                    <div class="actions" style="margin-top:auto">
                        <a class="btn btn-primary" href="{{ url('/phim/' . $phim->id) }}">Xem chi tiết</a>
                    </div>
                </div>
            </article>
        @empty
            <div class="panel">Chưa có phim để hiển thị.</div>
        @endforelse
    </div>
@endsection
