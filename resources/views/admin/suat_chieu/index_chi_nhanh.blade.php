@extends('layouts.admin')

@section('title', 'Quản lý suất chiếu')
@section('page_title', 'Quản lý suất chiếu')

@push('styles')
<style>
    .showtime-branch-index {
        width: min(1180px, 100%);
        margin: 0 auto;
    }
    .top-actions {
        display: flex;
        justify-content: space-between;
        gap: 14px;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }
    .filter-form {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }
    .filter-form input {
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
    .btn-dark { background: #374151; color: #fff; }
    .branch-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .branch-name {
        display: grid;
        gap: 4px;
    }
    .branch-name small {
        color: #6b7280;
        font-size: 12px;
        font-weight: 700;
    }
    .status-pill {
        display: inline-flex;
        width: fit-content;
        padding: 6px 10px;
        border-radius: 999px;
        background: #dcfce7;
        color: #166534;
        font-size: 12px;
        font-weight: 900;
    }
    .status-pill.off {
        background: #fee2e2;
        color: #991b1b;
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
    <section class="showtime-branch-index">
        <div class="top-actions">
            <form class="filter-form" method="GET" action="{{ route('admin.suatchieu.index') }}">
                <input name="keyword" placeholder="Tìm chi nhánh" value="{{ request('keyword') }}">
                <input type="date" name="ngay_chieu" value="{{ $ngayChieu }}">
                <button class="btn btn-dark" type="submit">Lọc</button>
                <a class="btn" href="{{ route('admin.suatchieu.index') }}">Làm mới</a>
            </form>
        </div>

        <table class="branch-table">
            <thead>
                <tr>
                    <th style="width: 64px;">ID</th>
                    <th>Chi nhánh</th>
                    <th style="width: 130px;">Khu vực</th>
                    <th style="width: 110px;">Số phòng</th>
                    <th style="width: 120px;">Suất sắp chiếu</th>
                    <th style="width: 130px;">Suất đang chiếu</th>
                    <th style="width: 130px;">Suất đã chiếu</th>
                    <th style="width: 130px;">Trạng thái</th>
                    <th style="width: 260px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($chiNhanhs as $chiNhanh)
                    <tr>
                        <td>{{ $chiNhanh->id }}</td>
                        <td>
                            <div class="branch-name">
                                <strong>{{ $chiNhanh->ten_chi_nhanh }}</strong>
                                <small>{{ $chiNhanh->dia_chi }}</small>
                            </div>
                        </td>
                        <td>{{ $chiNhanh->khuVuc?->ten_khu_vuc ?: 'Chưa gắn' }}</td>
                        <td>{{ $chiNhanh->phong_chieus_count }}</td>
                        <td>{{ $soSuatSapChieuTheoChiNhanh[$chiNhanh->id] ?? 0 }}</td>
                        <td>{{ $soSuatDangChieuTheoChiNhanh[$chiNhanh->id] ?? 0 }}</td>
                        <td>{{ $soSuatDaChieuTheoChiNhanh[$chiNhanh->id] ?? 0 }}</td>
                        <td>
                            <span class="status-pill {{ $chiNhanh->trang_thai !== 'hoat_dong' ? 'off' : '' }}">
                                {{ $chiNhanh->trang_thai === 'hoat_dong' ? 'Hoạt động' : 'Tạm ngừng' }}
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a class="btn" href="{{ route('admin.suatchieu.create', ['chi_nhanh_id' => $chiNhanh->id]) }}">Thêm suất</a>
                                <a class="btn btn-primary" href="{{ route('admin.suatchieu.chinhanh', ['chiNhanh' => $chiNhanh, 'ngay_chieu' => $ngayChieu]) }}">Sửa</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                            <td colspan="9">Chưa có chi nhánh nào</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="pagination-wrap">
            {{ $chiNhanhs->links('admin.partials.pagination') }}
        </div>
    </section>
@endsection
