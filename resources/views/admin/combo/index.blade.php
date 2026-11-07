@extends('layouts.admin')

@section('title', 'Quản lý combo')
@section('page_title', 'Quản lý combo')

@push('styles')
<style>
    .combo-admin {
        width: min(1180px, calc(100vw - 205px));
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
    }
    .filter-form input {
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
    .btn-danger { background: #ff1010; color: #000; }
    .btn-dark { background: #838383; color: #fff; }
    .combo-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 14px;
    }
    .combo-table th,
    .combo-table td {
        border-top: 1px solid #dedede;
        padding: 10px 8px;
        text-align: center;
        vertical-align: middle;
        font-weight: 700;
    }
    .combo-table th + th,
    .combo-table td + td { border-left: 2px solid #ececec; }
    .combo-table tbody tr:last-child td { border-bottom: 1px solid #dedede; }
    .combo-thumb {
        width: 64px;
        height: 64px;
        margin: 0 auto;
        border-radius: 5px;
        background: #efefef;
        overflow: hidden;
        display: grid;
        place-items: center;
        font-size: 11px;
    }
    .combo-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .combo-name {
        display: grid;
        gap: 4px;
        text-align: left;
    }
    .combo-name small {
        color: #686868;
        font-weight: 600;
        line-height: 1.35;
    }
    .status-pill {
        display: inline-flex;
        min-width: 88px;
        justify-content: center;
        padding: 6px 8px;
        border-radius: 999px;
        background: #dcfce7;
        color: #166534;
        font-size: 12px;
    }
    .status-pill.off {
        background: #fee2e2;
        color: #991b1b;
    }
    .row-actions {
        display: flex;
        justify-content: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .pagination-wrap {
        margin-top: 18px;
    }
</style>
@endpush

@section('content')
    <section class="combo-admin">
        <div class="top-actions">
            <form class="filter-form" method="GET" action="{{ route('admin.combo.index') }}">
                <input name="keyword" placeholder="Tìm tên combo" value="{{ request('keyword') }}">
                <button class="btn btn-dark" type="submit">Lọc</button>
                <a class="btn" href="{{ route('admin.combo.index') }}">Làm mới</a>
            </form>
            <a class="btn btn-primary" href="{{ route('admin.combo.create') }}">Thêm combo</a>
        </div>

        <table class="combo-table">
            <thead>
                <tr>
                    <th style="width: 64px;">ID</th>
                    <th style="width: 88px;">Ảnh</th>
                    <th>Tên combo</th>
                    <th style="width: 140px;">Giá</th>
                    <th style="width: 130px;">Trạng thái</th>
                    <th style="width: 170px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($combos as $combo)
                    <tr>
                        <td>{{ $combo->id }}</td>
                        <td>
                            <div class="combo-thumb">
                                @if ($combo->hinh_anh)
                                    <img src="{{ $combo->hinh_anh }}" alt="{{ $combo->ten_combo }}">
                                @else
                                    No image
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="combo-name">
                                <strong>{{ $combo->ten_combo }}</strong>
                                <small>{{ $combo->mo_ta ?: 'Chưa có mô tả' }}</small>
                            </div>
                        </td>
                        <td>{{ number_format($combo->gia, 0, ',', '.') }}đ</td>
                        <td>
                            <span class="status-pill {{ $combo->con_ban ? '' : 'off' }}">
                                {{ $combo->con_ban ? 'Đang bán' : 'Ngừng bán' }}
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-primary" href="{{ route('admin.combo.edit', $combo) }}">Sửa</a>
                                <form method="POST" action="{{ route('admin.combo.destroy', $combo) }}" onsubmit="return confirm('Xóa combo này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger" type="submit">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">Chưa có combo nào</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="pagination-wrap">
            {{ $combos->links('admin.partials.pagination') }}
        </div>
    </section>
@endsection
