@extends('layouts.user')

@section('body_class', 'flow-page film-detail-page')
@section('tieu_de', $phim->ten_phim)

@push('page_styles')
    <link rel="stylesheet" href="{{ asset('css/film-detail.css') }}?v={{ filemtime(public_path('css/film-detail.css')) }}">
@endpush

@section('noi_dung')
    @php
        $trangThaiPhim = ['dang_chieu' => 'Đang chiếu', 'sap_chieu' => 'Sắp chiếu', 'ngung_chieu' => 'Ngừng chiếu'][$phim->trang_thai] ?? 'Đang cập nhật';
        $theLoais = $phim->tags->where('loai', 'the_loai')->pluck('ten_tag');
        if ($theLoais->isEmpty()) $theLoais = collect(explode(',', (string) $phim->the_loai))->map(fn ($ten) => trim($ten))->filter();
        $khaDungService = app(\App\Services\SuatChieuKhaDungService::class);
    @endphp
    <svg class="film-icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <symbol id="film-ticket-icon" viewBox="0 0 24 24"><path d="M3 5h18v5a2 2 0 0 0 0 4v5H3v-5a2 2 0 0 0 0-4V5Zm12 0v3m0 2v4m0 2v3"/></symbol>
        <symbol id="film-clock-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></symbol>
        <symbol id="film-calendar-icon" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18M7 14h3m4 0h3m-10 3h3"/></symbol>
        <symbol id="film-chat-icon" viewBox="0 0 24 24"><path d="M20 10a8 7 0 0 1-8 7H8l-5 3 1-6a7 7 0 0 1-1-4 8 7 0 0 1 17 0Z"/><path d="M7 9h9m-9 4h6"/></symbol>
        <symbol id="film-pin-icon" viewBox="0 0 24 24"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
    </svg>
    <div class="film-detail-back"><a class="btn" href="{{ route('phim.danh_sach') }}">← Quay lại danh sách phim</a></div>

    <section class="film-surface film-overview" aria-labelledby="movie-title">
        <div class="film-main-poster">
            <span class="film-poster-badge">{{ $phim->thoi_luong }} phút</span>
            @if ($phim->poster)<img src="{{ $phim->poster }}" alt="Poster {{ $phim->ten_phim }}">@else<span class="film-poster-placeholder">{{ $phim->ten_phim }}</span>@endif
        </div>
        <div class="film-overview-copy">
            <div class="film-top-badges">
                <span class="film-state state-{{ $phim->trang_thai }}"><span aria-hidden="true">●</span> {{ $trangThaiPhim }}</span>
                <a class="film-rating-badge" href="#film-reviews"><span aria-hidden="true">★</span> {{ $danhGias->isNotEmpty() ? number_format($diemTrungBinh, 1) . ' / 5' : 'Chưa có đánh giá' }} <small>({{ $danhGias->count() }} đánh giá)</small></a>
            </div>
            <h1 id="movie-title">{{ $phim->ten_phim }}</h1>
            <div class="film-genre-line">
                @foreach ($theLoais as $tenTheLoai)<span>{{ $tenTheLoai }}</span>@endforeach
                <p><svg class="film-icon" aria-hidden="true"><use href="#film-clock-icon"/></svg>{{ $phim->thoi_luong }} phút</p>
            </div>
            <dl class="film-credits"><div><dt>Đạo diễn</dt><dd>{{ $phim->dao_dien ?: 'Đang cập nhật' }}</dd></div><div><dt>Diễn viên</dt><dd>{{ $phim->dien_vien ?: 'Đang cập nhật' }}</dd></div></dl>
            <div class="film-synopsis"><h2>Tóm tắt nội dung</h2><p>{{ $phim->mo_ta ?: 'Nội dung phim đang được cập nhật.' }}</p></div>
            <div class="film-overview-actions">
                <a class="btn btn-primary" href="#film-showtimes" data-film-scroll><svg class="film-icon" aria-hidden="true"><use href="#film-ticket-icon"/></svg>Đặt vé ngay</a>
                @if ($phim->trailer_url)<a class="btn film-trailer-button" href="{{ $phim->trailer_url }}" target="_blank" rel="noopener noreferrer"><span aria-hidden="true">▶</span>Xem trailer</a>@endif
            </div>
        </div>
    </section>

    <section id="film-showtimes" class="film-surface film-schedule" aria-labelledby="film-showtimes-title">
        <div class="film-section-heading">
            <div><h2 id="film-showtimes-title"><svg class="film-icon" aria-hidden="true"><use href="#film-calendar-icon"/></svg>Lịch chiếu & Suất chiếu</h2><p>Chọn ngày và khung giờ phù hợp để đặt vé.</p></div>
            <nav class="film-date-nav" aria-label="Ngày chiếu phim">
                @foreach ($ngayChieus as $ngay)
                    @php
                        $ngayCarbon = \Carbon\Carbon::parse($ngay);
                        $nhanNgay = $ngayCarbon->isToday() ? 'Hôm nay' : $ngayCarbon->locale('vi')->isoFormat('ddd');
                    @endphp
                    <a class="{{ $ngay === $ngayDangChon ? 'active' : '' }}" href="{{ route('phim.chi_tiet', ['phim' => $phim, 'ngay' => $ngay]) }}#film-showtimes" data-film-date="{{ $ngay }}" @if ($ngay === $ngayDangChon) aria-current="date" @endif>{{ $nhanNgay }} <span>({{ $ngayCarbon->format('d/m') }})</span></a>
                @endforeach
            </nav>
        </div>
        <p class="film-sr-only" data-film-day-status role="status" aria-live="polite"></p>
        @foreach ($ngayChieus as $ngay)
            <div class="film-day-panel" data-film-day="{{ $ngay }}" @if ($ngay !== $ngayDangChon) hidden @endif>
                @forelse (($suatChieusTheoNgay->get($ngay) ?? collect())->groupBy(fn ($suat) => $suat->phongChieu->chi_nhanh_id) as $suatsTaiRap)
                    @php
                        $chiNhanh = $suatsTaiRap->first()->phongChieu->chiNhanh;
                    @endphp
                    <article class="film-cinema-card">
                        <div class="film-cinema-heading"><h3>{{ $chiNhanh->ten_chi_nhanh }}</h3><p><svg class="film-icon" aria-hidden="true"><use href="#film-pin-icon"/></svg>{{ $chiNhanh->dia_chi }}</p></div>
                        @foreach ($suatsTaiRap->groupBy(fn ($suat) => ($suat->dinh_dang ?: '2D') . ' · ' . ($suat->ngon_ngu_hien_thi ?: 'Phụ đề Việt')) as $dinhDang => $suatsCungDinhDang)
                            <div class="film-format-group">
                                <span class="film-format-chip">{{ $dinhDang }}</span>
                                <div class="film-time-list">
                                    @foreach ($suatsCungDinhDang as $suat)
                                        @php
                                            $lyDoKhoa = $khaDungService->lyDoKhongTheBanTrucTiep($suat);
                                            $lyDoKhoaOnline = $khaDungService->lyDoKhongTheBanOnline($suat);
                                            $soGheTrong = max(0, (int) $suat->phongChieu->ghes_count - (int) $suat->so_ghe_da_giu);
                                            $gio = \Carbon\Carbon::parse($suat->gio_bat_dau)->format('H:i');
                                            $giaVe = number_format($suat->gia_ve_goc, 0, ',', '.') . ' đ';
                                        @endphp
                                        @if ($lyDoKhoa || $soGheTrong === 0)
                                            <span class="film-time-button is-disabled" aria-disabled="true" title="{{ $lyDoKhoa ?: 'Suất chiếu đã hết ghế' }}"><strong>{{ $gio }}</strong><small>{{ $suat->phongChieu->ten_phong }} · {{ $lyDoKhoa ? 'Đã khóa' : 'Hết ghế' }}</small></span>
                                        @else
                                            <a class="film-time-button {{ $lyDoKhoaOnline ? 'is-counter-only' : '' }}" href="{{ route('datve.chonghe', $suat) }}" title="{{ $lyDoKhoaOnline ?: 'Đặt vé online' }} · {{ $giaVe }}"><strong>{{ $gio }}</strong><small>{{ $suat->phongChieu->ten_phong }} · {{ $soGheTrong }} ghế trống</small>@if ($lyDoKhoaOnline)<span class="film-counter-label">Chỉ bán tại quầy</span>@endif</a>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </article>
                @empty
                    <div class="film-schedule-empty"><svg class="film-icon" aria-hidden="true"><use href="#film-calendar-icon"/></svg><h3>Chưa có suất chiếu trong ngày này</h3><p>Bạn thử chọn ngày khác hoặc xem lịch chiếu các phim đang có tại rạp.</p><a href="{{ route('lichchieu.danh_sach') }}">Xem lịch chiếu tại rạp →</a></div>
                @endforelse
            </div>
        @endforeach
    </section>

    <section id="film-reviews" class="film-surface film-reviews" aria-labelledby="film-reviews-title">
        <div class="film-section-heading"><h2 id="film-reviews-title"><svg class="film-icon" aria-hidden="true"><use href="#film-chat-icon"/></svg>Đánh giá & Bình luận</h2>
            @if ($duocDanhGia)<a class="btn film-write-review" href="#review-form" data-review-edit-button>{{ $danhGiaCuaToi ? 'Sửa đánh giá' : 'Viết đánh giá' }}</a>@else<a class="btn film-write-review" href="#film-review-permission">Viết đánh giá</a>@endif
        </div>
        <div class="film-review-grid">
            <div class="film-score-summary">
                <strong>{{ $danhGias->isNotEmpty() ? number_format($diemTrungBinh, 1) : '—' }}</strong>
                @include('phim._stars', ['value' => $diemTrungBinh])
                <p>{{ $danhGias->isNotEmpty() ? 'Dựa trên ' . $danhGias->count() . ' đánh giá của khách hàng' : 'Chưa có đánh giá cho phim này' }}</p>
            </div>
            <div class="film-review-list">
                @forelse ($danhGias as $danhGia)
                    @php
                        $reviewAvatarUrl = $danhGia->user?->avatarUrl();
                        $tenKhach = $danhGia->user?->name ?: 'Khách hàng';
                    @endphp
                    <article class="film-review-item">
                        <div class="film-review-avatar" aria-hidden="true">@if ($reviewAvatarUrl)<img src="{{ $reviewAvatarUrl }}" alt="" style="object-position: {{ $danhGia->user->avatarObjectPosition() }}; transform: scale({{ $danhGia->user->avatarScale() }});">@else{{ mb_strtoupper(mb_substr($tenKhach, 0, 1)) }}@endif</div>
                        <div class="film-review-copy"><div class="film-review-top"><h3>{{ $tenKhach }}</h3><time datetime="{{ $danhGia->created_at?->toIso8601String() }}">{{ $danhGia->created_at?->locale('vi')->diffForHumans() }}</time></div>
                            @include('phim._stars', ['value' => $danhGia->so_sao])
                            <p>{{ $danhGia->binh_luan ?: 'Khách hàng đã chấm điểm và chưa viết bình luận.' }}</p>
                            @auth
                                @if ($danhGia->user_id === auth()->id())
                                    <div class="film-review-actions">@if ($duocDanhGia)<a href="#review-form" data-review-edit-button>Sửa</a>@endif<form method="POST" action="{{ route('danhgia.xoa', $danhGia) }}" onsubmit="return confirm('Xóa đánh giá của bạn?');">@csrf @method('DELETE')<button type="submit">Xóa</button></form></div>
                                @endif
                            @endauth
                        </div>
                    </article>
                @empty
                    <div class="film-comments-empty"><h3>Chưa có bình luận nào.</h3><p>Chia sẻ cảm nhận của bạn sau khi xem phim tại CineViet.</p></div>
                @endforelse
            </div>
        </div>
        @include('phim._review_form')
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/film-detail.js') }}?v={{ filemtime(public_path('js/film-detail.js')) }}" defer></script>
@endpush
