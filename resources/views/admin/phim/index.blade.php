@extends('layouts.admin')

@section('title', 'Quản lý phim')
@section('page_title', 'Quản lý phim')

@section('page_badge')
    <span class="admin-count">{{ $phims->total() }} phim</span>
@endsection


@section('content')
    <section class="movie-admin">
        <div class="movie-toolbar">
            <form class="filter-form" method="GET" action="{{ route('admin.phim.index') }}">
                <div class="movie-search">
                    @include('admin.partials.icon', ['name' => 'search'])
                    <input type="search" name="keyword" aria-label="Tìm tên phim" placeholder="Tìm tên phim..." value="{{ request('keyword') }}">
                </div>
                <select name="trang_thai" aria-label="Trạng thái phim">
                    <option value="">Tất cả trạng thái</option>
                    @foreach ($trangThais as $value => $label)
                        <option value="{{ $value }}" @selected(request('trang_thai') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-dark" type="submit">Lọc</button>
                <a class="btn" href="{{ route('admin.phim.index') }}">Làm mới</a>
            </form>
            <a class="btn btn-primary" href="{{ route('admin.phim.create') }}">@include('admin.partials.icon', ['name' => 'plus']) Thêm phim</a>
        </div>

        <div class="movie-data-card">
        <div class="movie-table-scroll">
        <table class="movie-table">
            <thead>
                <tr>
                    <th style="width: 64px;">ID</th>
                    <th style="width: 78px;">Poster</th>
                    <th>Tên phim & Đạo diễn</th>
                    <th style="width: 96px;">Thời lượng</th>
                    <th style="width: 118px;">Trạng thái</th>
                    <th style="width: 160px;">Thể loại</th>
                    <th style="width: 160px;">Quốc gia</th>
                    <th style="width: 170px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($phims as $phim)
                    <tr>
                        <td>{{ $phim->id }}</td>
                        <td>
                            <div class="poster-thumb">
                                @if ($phim->poster)
                                    <img src="{{ $phim->poster }}" alt="{{ $phim->ten_phim }}" loading="lazy">
                                @else
                                    Chưa có poster
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="movie-name">
                                <strong>{{ $phim->ten_phim }}</strong>
                                <small>{{ $phim->dao_dien ?: 'Chưa có đạo diễn' }}</small>
                            </div>
                        </td>
                        <td>{{ $phim->thoi_luong }} phút</td>
                        <td>
                            <span class="status-pill status-{{ $phim->trang_thai }}">{{ $trangThais[$phim->trang_thai] ?? $phim->trang_thai }}</span>
                            @if ($phim->an_khoi_danh_muc)
                                <div>Đã ẩn khỏi danh mục</div>
                            @endif
                        </td>
                        <td>{{ $phim->the_loai ?: 'Chưa phân loại' }}</td>
                        <td>{{ $phim->quoc_gia ?: 'Chưa có quốc gia' }}</td>
                        <td>
                            <div class="row-actions">
                                <a class="btn" href="{{ route('admin.phim.edit', $phim) }}" aria-label="Sửa phim {{ $phim->ten_phim }}">@include('admin.partials.icon', ['name' => 'edit']) Sửa</a>
                                <form method="POST" action="{{ route('admin.phim.destroy', $phim) }}" onsubmit="return confirm('Xóa phim này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger" type="submit" aria-label="Xóa phim {{ $phim->ten_phim }}">@include('admin.partials.icon', ['name' => 'trash']) Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">Chưa có phim nào</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <div class="movie-table-footer">
            <p>@if ($phims->count()) Hiển thị <strong>{{ $phims->firstItem() }}–{{ $phims->lastItem() }}</strong> trong tổng số <strong>{{ $phims->total() }}</strong> phim @else Không có phim phù hợp @endif</p>
            {{ $phims->links('admin.partials.pagination') }}
        </div>
        </div>
    </section>
@endsection
