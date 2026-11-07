@extends('layouts.admin')

@section('title', 'Quản lý đánh giá phim')
@section('page_title', 'Quản lý đánh giá phim')

@push('styles')
<style>
    .review-admin { width: min(1180px, 100%); margin: 0 auto; }
    .review-filter {
        display: grid;
        grid-template-columns: minmax(220px, 1fr) 140px 170px auto auto;
        gap: 10px;
        margin-bottom: 18px;
    }
    .review-filter input,
    .review-filter select {
        width: 100%;
        padding: 8px 10px;
    }
    .review-table { table-layout: fixed; }
    .review-table th:nth-child(1) { width: 190px; }
    .review-table th:nth-child(2) { width: 170px; }
    .review-table th:nth-child(3) { width: 92px; }
    .review-table th:nth-child(5) { width: 150px; }
    .review-table th:nth-child(6) { width: 118px; }
    .review-table th:nth-child(7) { width: 190px; }
    .review-comment {
        display: -webkit-box;
        overflow: hidden;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        color: #374151;
        font-weight: 700;
        line-height: 1.45;
    }
    .review-stars {
        color: #d97706;
        font-weight: 900;
        white-space: nowrap;
    }
    .review-meta {
        display: block;
        margin-top: 4px;
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }
    .review-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .btn-warning {
        background: #f59e0b !important;
        color: #111827 !important;
    }
    .btn-success {
        background: #22c55e !important;
        color: #052e16 !important;
    }
    @media (max-width: 980px) {
        .review-filter { grid-template-columns: 1fr 1fr; }
        .review-filter .btn { width: 100%; }
    }
</style>
@endpush

@section('content')
<section class="review-admin">
    <form class="filter-form review-filter" method="GET" action="{{ route('admin.danhgia.index') }}">
        <input
            name="q"
            value="{{ request('q') }}"
            placeholder="Tìm theo tên phim, tên khách, email, SĐT hoặc bình luận"
        >
        <select name="so_sao">
            <option value="">Tất cả sao</option>
            @for ($sao = 5; $sao >= 1; $sao--)
                <option value="{{ $sao }}" @selected((string) request('so_sao') === (string) $sao)>{{ $sao }} sao</option>
            @endfor
        </select>
        <select name="trang_thai">
            <option value="">Tất cả trạng thái</option>
            <option value="dang_hien" @selected(request('trang_thai') === 'dang_hien')>Đang hiện</option>
            <option value="da_an" @selected(request('trang_thai') === 'da_an')>Đã ẩn</option>
        </select>
        <button class="btn btn-dark" type="submit">Lọc</button>
        <a class="btn" href="{{ route('admin.danhgia.index') }}">Làm mới</a>
    </form>

    <table class="review-table">
        <thead>
            <tr>
                <th>Phim</th>
                <th>Khách</th>
                <th>Số sao</th>
                <th>Bình luận</th>
                <th>Ngày gửi</th>
                <th>Trạng thái</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($danhGias as $danhGia)
                <tr>
                    <td>{{ $danhGia->phim?->ten_phim ?: '-' }}</td>
                    <td>
                        {{ $danhGia->user?->name ?: 'Khách hàng' }}
                        <span class="review-meta">{{ $danhGia->user?->email ?: $danhGia->user?->so_dien_thoai ?: '-' }}</span>
                    </td>
                    <td>
                        <span class="review-stars">{{ $danhGia->so_sao }}/5</span>
                    </td>
                    <td>
                        <span class="review-comment" title="{{ $danhGia->binh_luan ?: 'Không có bình luận.' }}">
                            {{ $danhGia->binh_luan ?: 'Không có bình luận.' }}
                        </span>
                    </td>
                    <td>{{ $danhGia->created_at?->format('d/m/Y H:i') }}</td>
                    <td>
                        <span class="status-pill {{ $danhGia->an_hien ? '' : 'off' }}">
                            {{ $danhGia->an_hien ? 'Đang hiện' : 'Đã ẩn' }}
                        </span>
                    </td>
                    <td>
                        <div class="review-actions">
                            <form method="POST" action="{{ route('admin.danhgia.toggle', $danhGia) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn {{ $danhGia->an_hien ? 'btn-warning' : 'btn-success' }}" type="submit">
                                    {{ $danhGia->an_hien ? 'Ẩn' : 'Hiện' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.danhgia.destroy', $danhGia) }}" onsubmit="return confirm('Xóa vĩnh viễn đánh giá này?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger" type="submit">Xóa vĩnh viễn</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">Không tìm thấy đánh giá phù hợp.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="pagination-wrap">
        {{ $danhGias->links('admin.partials.pagination') }}
    </div>
</section>
@endsection
