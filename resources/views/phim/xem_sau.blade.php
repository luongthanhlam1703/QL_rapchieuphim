@extends('layouts.user')

@section('body_class', 'account-page account-ledger')

@section('tieu_de', 'Phim đã lưu')



@section('noi_dung')
<div class="profile-content">
        <div class="catalog-heading"><h2>Phim đã lưu</h2><span>{{ $phims->total() }} phim yêu thích</span></div>

        @if ($phims->isNotEmpty())
            <div class="profile-grid-list">
                @foreach ($phims as $phim)
                    <article class="saved-movie-card">
                        <form method="POST" action="{{ route('phim.xemsau', $phim) }}">
                            @csrf
                            <button class="saved-remove" type="submit">♥ Bỏ lưu</button>
                        </form>
                        <div class="poster">
                            @if ($phim->poster)
                                <img src="{{ $phim->poster }}" alt="{{ $phim->ten_phim }}">
                            @else
                                {{ $phim->ten_phim }}
                            @endif
                        </div>
                        <div class="saved-movie-body">
                            <span class="tag">{{ $phim->trang_thai == 'dang_chieu' ? 'Đang chiếu' : 'Sắp chiếu' }}</span>
                            <h3>{{ $phim->ten_phim }}</h3>
                            <p class="muted">{{ $phim->tags->where('loai', 'the_loai')->pluck('ten_tag')->join(', ') ?: 'Chưa phân loại' }} - {{ $phim->thoi_luong }} phút</p>
                            <p>{{ \Illuminate\Support\Str::limit($phim->mo_ta, 90) }}</p>
                            <div class="actions" style="margin-top:auto">
                                <a class="btn btn-primary" href="{{ url('/phim/' . $phim->id) }}">Xem chi tiết</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <section class="profile-card saved-empty">
                <p>Bạn chưa lưu phim nào.</p>
                <a class="btn btn-primary" href="{{ url('/phim') }}">Xem phim</a>
            </section>
        @endif

        {{ $phims->links('partials.cinema-pagination') }}
    </div>
@endsection
