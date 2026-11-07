@extends('layouts.user')

@section('tieu_de', 'Danh sách phim')

@section('body_class', 'catalog-page')

@section('noi_dung')
    <div class="catalog-toolbar content-shell">
        <nav class="movie-status-tabs" aria-label="Trạng thái phim">
            <a class="{{ ! request('trang_thai') ? 'active' : '' }}" href="{{ route('phim.danh_sach', request()->except('trang_thai', 'page')) }}">Tất cả phim</a>
            <a class="{{ request('trang_thai') === 'dang_chieu' ? 'active' : '' }}" href="{{ route('phim.danh_sach', array_merge(request()->except('page'), ['trang_thai' => 'dang_chieu'])) }}">Đang chiếu</a>
            <a class="{{ request('trang_thai') === 'sap_chieu' ? 'active' : '' }}" href="{{ route('phim.danh_sach', array_merge(request()->except('page'), ['trang_thai' => 'sap_chieu'])) }}">Sắp chiếu</a>
        </nav>
        <form method="GET" action="{{ url('/phim') }}" class="catalog-search">
            @foreach (request()->only('trang_thai', 'sap_xep', 'tag', 'thang', 'chieu_som') as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <input type="search" name="keyword" aria-label="Tìm tên phim" placeholder="Tìm tên phim..." value="{{ request('keyword') }}">
            <button class="btn btn-primary" type="submit">Tìm kiếm</button>
            <a class="btn" href="{{ url('/phim') }}">Làm mới</a>
        </form>
    </div>

    <div class="movie-page content-shell">
        <aside class="filter-sidebar">
            <div class="filter-heading"><span class="page-eyebrow">CHỌN PHIM CỦA BẠN</span><h2>Lọc phim</h2></div>
            <details class="filter-group" name="movie-filters">
                <summary class="filter-button">{{ request('sap_xep') === 'moi_nhat' ? 'Mới nhất' : 'Phổ biến' }}</summary>
                <div class="filter-menu">
                    <a class="{{ request('sap_xep', 'pho_bien') === 'pho_bien' ? 'active' : '' }}" href="{{ route('phim.danh_sach', array_merge(request()->except('page'), ['sap_xep' => 'pho_bien'])) }}">Phổ biến</a>
                    <a class="{{ request('sap_xep') === 'moi_nhat' ? 'active' : '' }}" href="{{ route('phim.danh_sach', array_merge(request()->except('page'), ['sap_xep' => 'moi_nhat'])) }}">Mới nhất</a>
                </div>
            </details>

            <details class="filter-group" name="movie-filters">
                <summary class="filter-button">Thể loại</summary>
                <div class="filter-menu">
                    <a href="{{ route('phim.danh_sach', request()->except('tag', 'page')) }}">Tất cả</a>
                    @foreach ($tagsTheLoai as $tag)
                        <a class="{{ request('tag') === $tag->slug ? 'active' : '' }}" href="{{ route('phim.danh_sach', array_merge(request()->except('page'), ['tag' => $tag->slug])) }}">{{ $tag->ten_tag }}</a>
                    @endforeach
                </div>
            </details>

            <details class="filter-group" name="movie-filters">
                <summary class="filter-button">Ngôn ngữ</summary>
                <div class="filter-menu">
                    <a href="{{ route('phim.danh_sach', request()->except('tag', 'page')) }}">Tất cả</a>
                    @foreach ($tagsNgonNgu as $tag)
                        <a class="{{ request('tag') === $tag->slug ? 'active' : '' }}" href="{{ route('phim.danh_sach', array_merge(request()->except('page'), ['tag' => $tag->slug])) }}">{{ $tag->ten_tag }}</a>
                    @endforeach
                </div>
            </details>
        </aside>

        <div>
            <div class="catalog-heading"><h2>Danh sách phim</h2><span>{{ $phims->total() }} phim</span></div>
            <div class="movie-grid">
                @forelse ($phims as $phim)
                    <article class="movie-card">
                        @if ($phim->created_at && $phim->created_at->greaterThanOrEqualTo(now()->subMonth()))
                            <span class="new-ribbon">Mới</span>
                        @endif

                        @auth
                            <form method="POST" action="{{ route('phim.xemsau', $phim) }}">
                                @csrf
                                <button class="save-heart {{ in_array($phim->id, $phimDaLuuIds) ? 'saved' : '' }}" type="submit" title="Lưu xem sau">♥</button>
                            </form>
                        @else
                            <a class="save-heart" href="{{ route('login') }}" title="Đăng nhập để lưu xem sau">♥</a>
                        @endauth

                        <div class="poster">
                            @if ($phim->poster)
                                <img src="{{ $phim->poster }}" alt="{{ $phim->ten_phim }}" loading="lazy">
                            @else
                                {{ $phim->ten_phim }}
                            @endif
                        </div>
                        <div class="movie-card-body">
                            <span class="tag">{{ $phim->trang_thai == 'dang_chieu' ? 'Đang chiếu' : 'Sắp chiếu' }}</span>
                            <h3>{{ $phim->ten_phim }}</h3>
                            <p class="muted">{{ $phim->tags->where('loai', 'the_loai')->pluck('ten_tag')->join(', ') ?: 'Chưa phân loại' }} - {{ $phim->thoi_luong }} phút</p>
                            <div class="tag-list">
                                @foreach ($phim->tags->take(3) as $tag)
                                    <span class="tiny-tag">{{ $tag->ten_tag }}</span>
                                @endforeach
                            </div>
                            <p>{{ \Illuminate\Support\Str::limit($phim->mo_ta, 70) }}</p>
                            <div class="actions" style="margin-top:auto">
                                <a class="btn btn-primary" href="{{ url('/phim/' . $phim->id) }}">Xem chi tiết</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="panel">Không tìm thấy phim nào.</div>
                @endforelse
            </div>

            {{ $phims->links('partials.cinema-pagination') }}
        </div>
    </div>
@endsection
