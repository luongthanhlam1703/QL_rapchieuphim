@extends('layouts.admin')

@section('title', 'Quản lý chi nhánh')
@section('page_title', 'Quản lý chi nhánh')

@push('styles')
<style>
    .branch-admin {
        width: min(900px, calc(100vw - 205px));
        margin: 0 auto;
    }
    .top-actions {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 16px;
        align-items: center;
        margin-bottom: 18px;
    }
    .filter-form {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }
    .filter-form input,
    .filter-form select {
        height: 36px;
        border: 1px solid #cfcfcf;
        border-radius: 6px;
        padding: 0 10px;
        font-weight: 700;
    }
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 82px;
        min-height: 34px;
        padding: 7px 13px;
        border: 0;
        border-radius: 17px;
        background: #d9d9d9;
        color: #000;
        text-decoration: none;
        font-weight: 800;
        cursor: pointer;
    }
    .btn-primary { background: #ffb914; }
    .btn-danger { background: #ff1010; }
    .btn-dark { background: #838383; color: #fff; }
    .branch-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 14px;
    }
    .branch-table th,
    .branch-table td {
        border-top: 1px solid #dedede;
        padding: 10px 8px;
        text-align: center;
        vertical-align: middle;
        font-weight: 700;
    }
    .branch-table th + th,
    .branch-table td + td { border-left: 2px solid #ececec; }
    .branch-table tbody tr:last-child td { border-bottom: 1px solid #dedede; }
    .branch-name {
        display: grid;
        gap: 4px;
        text-align: left;
    }
    .branch-name small {
        color: #686868;
        font-weight: 600;
        line-height: 1.35;
    }
    .status-pill {
        display: inline-flex;
        min-width: 86px;
        justify-content: center;
        padding: 6px 8px;
        border-radius: 999px;
        background: #d6d6d6;
        font-size: 12px;
    }
    .status-pill.off { background: #ffdddd; }
    .row-actions {
        display: flex;
        justify-content: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .pagination-wrap { margin-top: 18px; }
</style>
@endpush

@section('content')
    <section class="branch-admin">
        <div class="top-actions">
            <form class="filter-form" method="GET" action="{{ route('admin.chinhanh.index') }}">
                <input name="keyword" placeholder="Tìm chi nhánh" value="{{ request('keyword') }}">
                <select name="khu_vuc_id">
                    <option value="">Tất cả khu vực</option>
                    @foreach ($khuVucs as $khuVuc)
                        <option value="{{ $khuVuc->id }}" @selected((string) request('khu_vuc_id') === (string) $khuVuc->id)>{{ $khuVuc->ten_khu_vuc }}</option>
                    @endforeach
                </select>
                <select name="trang_thai">
                    <option value="">Tất cả trạng thái</option>
                    @foreach ($trangThais as $value => $label)
                        <option value="{{ $value }}" @selected(request('trang_thai') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-dark" type="submit">Lọc</button>
                <a class="btn" href="{{ route('admin.chinhanh.index') }}">Làm mới</a>
            </form>
            <a class="btn btn-primary" href="{{ route('admin.chinhanh.create') }}">Thêm chi nhánh</a>
        </div>

        <p role="status">Tổng số rạp: <strong>{{ $tongSoChiNhanh }}</strong> · Kết quả: <strong>{{ $chiNhanhs->total() }}</strong></p>
        <table class="branch-table">
            <thead>
                <tr>
                    <th style="width: 62px;">STT</th>
                    <th style="width: 62px;">ID</th>
                    <th>Chi nhánh</th>
                    <th style="width: 130px;">Khu vực</th>
                    <th style="width: 120px;">Điện thoại</th>
                    <th style="width: 95px;">Số phòng</th>
                    <th style="width: 112px;">Trạng thái</th>
                    <th style="width: 170px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($chiNhanhs as $chiNhanh)
                    <tr>
                        <td>{{ $chiNhanhs->firstItem() + $loop->index }}</td>
                        <td>{{ $chiNhanh->id }}</td>
                        <td>
                            <div class="branch-name">
                                <strong>{{ $chiNhanh->ten_chi_nhanh }}</strong>
                                <small>{{ $chiNhanh->dia_chi }}</small>
                            </div>
                        </td>
                        <td>{{ $chiNhanh->khuVuc?->ten_khu_vuc ?: 'Chưa gán' }}</td>
                        <td>{{ $chiNhanh->so_dien_thoai ?: '-' }}</td>
                        <td>{{ $chiNhanh->phong_chieus_count }}</td>
                        <td>
                            <span class="status-pill {{ $chiNhanh->trang_thai === 'tam_ngung' ? 'off' : '' }}">
                                {{ $trangThais[$chiNhanh->trang_thai] ?? $chiNhanh->trang_thai }}
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-primary" href="{{ route('admin.chinhanh.edit', $chiNhanh) }}">Sửa</a>
                                <form method="POST" action="{{ route('admin.chinhanh.destroy', $chiNhanh) }}" onsubmit="return confirm('Xóa chi nhánh này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger" type="submit">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">Chưa có chi nhánh nào</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="pagination-wrap">
            {{ $chiNhanhs->links('admin.partials.pagination') }}
        </div>
    </section>
@endsection
