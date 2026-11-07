@extends('layouts.admin')

@section('title', 'Quản lý suất chiếu')
@section('page_title', 'Quản lý suất chiếu')

@push('styles')
<style>
    .showtime-admin {
        width: min(1180px, 100%);
        margin: 0 auto;
    }
    .showtime-main {
        display: grid;
        gap: 18px;
    }
    .top-actions {
        display: flex;
        justify-content: space-between;
        gap: 14px;
        align-items: center;
        flex-wrap: wrap;
    }
    .filter-form {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }
    .filter-form input,
    .filter-form select {
        padding: 0 10px;
    }
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 82px;
        min-height: 38px;
        padding: 8px 14px;
        border: 0;
        border-radius: 8px;
        background: #eef2f7;
        color: #111827;
        font-weight: 900;
        text-decoration: none;
        cursor: pointer;
    }
    .btn-primary { background: #f5b301; }
    .btn-danger { background: #ef4444; color: #fff; }
    .btn-dark { background: #374151; color: #fff; }
    .btn-disabled {
        opacity: .55;
        cursor: not-allowed !important;
        box-shadow: none !important;
    }
    .showtime-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .movie-cell,
    .room-cell,
    .meta-cell {
        display: grid;
        gap: 4px;
    }
    .movie-cell small,
    .room-cell small,
    .meta-cell small {
        color: #6b7280;
        font-size: 12px;
        font-weight: 700;
    }
    .locked-pill {
        display: inline-flex;
        width: fit-content;
        padding: 5px 9px;
        border-radius: 999px;
        background: #fff7ed;
        color: #9a3412;
        font-size: 12px;
        font-weight: 900;
    }
    .row-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .pagination-wrap { margin-top: 18px; }
</style>
@endpush

@section('content')
    <section class="showtime-admin">
        <div class="showtime-main">
            <div class="top-actions">
                <form class="filter-form" method="GET" action="{{ route('admin.suatchieu.index') }}">
                    <input name="keyword" placeholder="Tìm phim, phòng, chi nhánh" value="{{ request('keyword') }}">
                    <select name="chi_nhanh_id">
                        <option value="">Tat ca chi nhanh</option>
                        @foreach ($chiNhanhs as $chiNhanh)
                            <option value="{{ $chiNhanh->id }}" @selected((string) request('chi_nhanh_id') === (string) $chiNhanh->id)>
                                {{ $chiNhanh->ten_chi_nhanh }}
                            </option>
                        @endforeach
                    </select>
                    <input type="date" name="ngay_chieu" value="{{ request('ngay_chieu') }}">
                    <button class="btn btn-dark" type="submit">Lọc</button>
                    <a class="btn" href="{{ route('admin.suatchieu.index') }}">Làm mới</a>
                </form>
                <a class="btn btn-primary" href="{{ route('admin.suatchieu.create') }}">Thêm suất chiếu</a>
            </div>

            <table class="showtime-table">
                <thead>
                    <tr>
                        <th style="width: 64px;">ID</th>
                        <th>Phim</th>
                        <th style="width: 220px;">Chi nhanh / phong</th>
                        <th style="width: 120px;">Ngày</th>
                        <th style="width: 150px;">Gio</th>
                        <th style="width: 120px;">Gia ve</th>
                        <th style="width: 160px;">Hien thi</th>
                        <th style="width: 170px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suatChieus as $suatChieu)
                        @php
                            $batDauSuat = \Carbon\Carbon::parse(\Carbon\Carbon::parse($suatChieu->ngay_chieu)->format('Y-m-d') . ' ' . $suatChieu->gio_bat_dau, 'Asia/Ho_Chi_Minh');
                            $ketThucSuat = \Carbon\Carbon::parse(\Carbon\Carbon::parse($suatChieu->ngay_chieu)->format('Y-m-d') . ' ' . $suatChieu->gio_ket_thuc, 'Asia/Ho_Chi_Minh');

                            if ($ketThucSuat->lte($batDauSuat)) {
                                $ketThucSuat->addDay();
                            }

                            $dangChieu = \Carbon\Carbon::now('Asia/Ho_Chi_Minh')->betweenIncluded($batDauSuat, $ketThucSuat);
                            $khoaSua = $dangChieu || $suatChieu->ves_count > 0;
                        @endphp
                        <tr>
                            <td>{{ $suatChieu->id }}</td>
                            <td>
                                <div class="movie-cell">
                                    <strong>{{ $suatChieu->phim?->ten_phim ?: 'Phim đã xóa' }}</strong>
                                    @if ($suatChieu->ves_count > 0)
                                        <span class="locked-pill">Đã có {{ $suatChieu->ves_count }} vé</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="room-cell">
                                    @if ($suatChieu->phongChieu?->chiNhanh)
                                        <a href="{{ route('admin.suatchieu.chinhanh', $suatChieu->phongChieu->chiNhanh) }}">
                                            <strong>{{ $suatChieu->phongChieu->chiNhanh->ten_chi_nhanh }}</strong>
                                        </a>
                                    @else
                                        <strong>-</strong>
                                    @endif
                                    <small>{{ $suatChieu->phongChieu?->ten_phong ?: '-' }}</small>
                                </div>
                            </td>
                            <td>{{ \Carbon\Carbon::parse($suatChieu->ngay_chieu)->format('d/m/Y') }}</td>
                            <td>
                                {{ \Carbon\Carbon::parse($suatChieu->gio_bat_dau)->format('H:i') }}
                                -
                                {{ \Carbon\Carbon::parse($suatChieu->gio_ket_thuc)->format('H:i') }}
                            </td>
                            <td>{{ number_format($suatChieu->gia_ve_goc, 0, ',', '.') }}d</td>
                            <td>
                                <div class="meta-cell">
                                    <strong>{{ $suatChieu->dinh_dang ?: '2D' }}</strong>
                                    <small>{{ $suatChieu->ngon_ngu_hien_thi ?: 'Phụ đề Việt' }}</small>
                                </div>
                            </td>
                            <td>
                                <div class="row-actions">
                                    @if ($khoaSua)
                                        <button class="btn btn-primary btn-disabled" type="button" disabled>Sửa</button>
                                    @else
                                        <a class="btn btn-primary" href="{{ route('admin.suatchieu.edit', $suatChieu) }}">Sửa</a>
                                    @endif
                                    <form method="POST" action="{{ route('admin.suatchieu.destroy', $suatChieu) }}" onsubmit="return confirm('Xóa suất chiếu này?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger" type="submit">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">Chưa có suất chiếu nào</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="pagination-wrap">
                {{ $suatChieus->links('admin.partials.pagination') }}
            </div>
        </div>
    </section>
@endsection
