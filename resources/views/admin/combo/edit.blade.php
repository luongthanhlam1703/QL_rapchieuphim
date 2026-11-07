@extends('layouts.admin')

@section('title', 'Sửa combo')
@section('page_title', 'Quản lý combo')

@push('styles')
<style>
    .combo-form-page {
        width: min(900px, calc(100vw - 205px));
        margin: 0 auto;
    }
    .form-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }
    .form-head h2 {
        margin: 0;
        font-size: 20px;
    }
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 86px;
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
    .form-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 280px;
        gap: 18px;
        align-items: start;
    }
    .form-panel {
        border-top: 1px solid #dedede;
        padding: 16px 0 4px;
    }
    .form-panel h3 {
        margin: 0 0 14px;
        text-align: center;
        font-size: 16px;
    }
    .field-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .field {
        display: grid;
        gap: 6px;
    }
    .field.full { grid-column: 1 / -1; }
    label {
        font-weight: 800;
        font-size: 14px;
    }
    input,
    textarea {
        width: 100%;
        border: 1px solid #cfcfcf;
        border-radius: 7px;
        padding: 10px 11px;
        font: inherit;
        font-weight: 600;
        background: #fff;
    }
    textarea {
        min-height: 118px;
        resize: vertical;
    }
    .image-preview {
        width: 180px;
        min-height: 180px;
        margin: 0 auto 12px;
        border-radius: 7px;
        background: #efefef;
        display: grid;
        place-items: center;
        overflow: hidden;
        text-align: center;
        font-weight: 800;
        color: #777;
    }
    .image-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .check-item {
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: 38px;
        padding: 8px;
        border-radius: 7px;
        background: #f3f3f3;
        font-weight: 700;
    }
    .check-item input {
        width: auto;
    }
    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 18px;
    }
    @media (max-width: 880px) {
        .form-grid { grid-template-columns: 1fr; }
        .field-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    <section class="combo-form-page">
        <div class="form-head">
            <h2>Sửa combo</h2>
            <a class="btn" href="{{ route('admin.combo.index') }}">Quay lại</a>
        </div>

        <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
            @csrf
            @method($method)

            <div class="form-grid">
                <div>
                    <div class="form-panel">
                        <h3>Thông tin combo</h3>
                        <div class="field-grid">
                            <div class="field full">
                                <label>Tên combo *</label>
                                <input name="ten_combo" value="{{ old('ten_combo', $combo->ten_combo) }}" required>
                            </div>
                            <div class="field">
                                <label>Giá *</label>
                                <input type="number" name="gia" min="0" step="1000" value="{{ old('gia', $combo->gia) }}" required>
                            </div>
                            <div class="field">
                                <label class="check-item">
                                    <input type="checkbox" name="con_ban" value="1" @checked(old('con_ban', $combo->con_ban))>
                                    Đang bán
                                </label>
                            </div>
                            <div class="field full">
                                <label>Mô tả</label>
                                <textarea name="mo_ta">{{ old('mo_ta', $combo->mo_ta) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <aside>
                    <div class="form-panel">
                        <h3>Ảnh combo</h3>
                        <div class="image-preview">
                            @if ($combo->hinh_anh)
                                <img src="{{ $combo->hinh_anh }}" alt="{{ $combo->ten_combo }}">
                            @else
                                Chưa có ảnh
                            @endif
                        </div>
                        <div class="field">
                            <label>Upload ảnh mới</label>
                            <input type="file" name="hinh_anh" accept="image/*">
                        </div>
                    </div>
                </aside>
            </div>

            <div class="form-actions">
                <a class="btn" href="{{ route('admin.combo.index') }}">Hủy</a>
                <button class="btn btn-primary" type="submit">Cập nhật</button>
            </div>
        </form>
    </section>
@endsection
