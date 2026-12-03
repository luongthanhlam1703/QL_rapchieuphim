@extends('layouts.admin')

@section('title', $phim->exists ? 'Sửa phim' : 'Thêm phim')
@section('page_title', 'Quản lý phim')

@push('styles')
<style>
    .movie-form-page {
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
    .field input[type="checkbox"] { width: auto; }
    label {
        font-weight: 800;
        font-size: 14px;
    }
    input,
    select,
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
    .poster-preview {
        width: 160px;
        min-height: 220px;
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
    .poster-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .tag-groups {
        display: grid;
        gap: 16px;
    }
    .tag-group {
        border-top: 1px solid #dedede;
        padding-top: 12px;
    }
    .tag-group h4 {
        margin: 0 0 10px;
        font-size: 15px;
    }
    .check-list {
        display: grid;
        gap: 8px;
    }
    .check-item {
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: 32px;
        padding: 6px 8px;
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
    @php
        $selectedTags = collect(old('tags', $phim->exists ? $phim->tags->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
        $ngayKhoiChieu = old('ngay_khoi_chieu', $phim->ngay_khoi_chieu ? \Carbon\Carbon::parse($phim->ngay_khoi_chieu)->format('Y-m-d') : '');
    @endphp

    <section class="movie-form-page">
        <div class="form-head">
            <h2>{{ $phim->exists ? 'Sửa phim' : 'Thêm phim mới' }}</h2>
            <a class="btn" href="{{ route('admin.phim.index') }}">Quay lai</a>
        </div>

        <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif

            <div class="form-grid">
                <div>
                    <div class="form-panel">
                        <h3>Thong tin co ban</h3>
                        <div class="field-grid">
                            <div class="field full">
                                <label>Ten phim *</label>
                                <input name="ten_phim" value="{{ old('ten_phim', $phim->ten_phim) }}" required>
                            </div>
                            <div class="field">
                                <label>Thoi luong (phut) *</label>
                                <input type="number" name="thoi_luong" min="1" value="{{ old('thoi_luong', $phim->thoi_luong) }}" required>
                            </div>
                            <div class="field">
                                <label>Trạng thái *</label>
                                <select name="trang_thai" required>
                                    @foreach ($trangThais as $value => $label)
                                        <option value="{{ $value }}" @selected(old('trang_thai', $phim->trang_thai) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field full">
                                <input type="hidden" name="an_khoi_danh_muc" value="0">
                                <label>
                                    <input type="checkbox" name="an_khoi_danh_muc" value="1" @checked(old('an_khoi_danh_muc', $phim->an_khoi_danh_muc))>
                                    Ẩn khỏi danh mục phim
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-panel">
                        <h3>Thong tin mo ta</h3>
                        <div class="field-grid">
                            <div class="field full">
                                <label>Noi dung / tom tat</label>
                                <textarea name="mo_ta">{{ old('mo_ta', $phim->mo_ta) }}</textarea>
                            </div>
                            <div class="field">
                                <label>Dao dien</label>
                                <input name="dao_dien" value="{{ old('dao_dien', $phim->dao_dien) }}">
                            </div>
                            <div class="field">
                                <label>Dien vien</label>
                                <input name="dien_vien" value="{{ old('dien_vien', $phim->dien_vien) }}">
                            </div>
                            <div class="field">
                                <label>Quốc gia sản xuất</label>
                                <input name="quoc_gia" value="{{ old('quoc_gia', $phim->quoc_gia) }}">
                            </div>
                            <div class="field">
                                <label>Ngày khởi chiếu</label>
                                <input type="date" name="ngay_khoi_chieu" value="{{ $ngayKhoiChieu }}">
                            </div>
                            <div class="field full">
                                <label>Trailer URL</label>
                                <input type="url" name="trailer_url" placeholder="https://www.youtube.com/watch?v=..." value="{{ old('trailer_url', $phim->trailer_url) }}">
                            </div>
                        </div>
                    </div>
                </div>

                <aside>
                    <div class="form-panel">
                        <h3>Poster</h3>
                        <div class="poster-preview">
                            @if ($phim->poster)
                                <img src="{{ $phim->poster }}" alt="{{ $phim->ten_phim }}">
                            @else
                                Chưa có poster
                            @endif
                        </div>
                        <div class="field">
                            <label>Upload poster</label>
                            <input type="file" name="poster" accept="image/*">
                        </div>
                    </div>

                    <div class="form-panel tag-groups">
                        <h3>Thể loại & ngôn ngữ</h3>
                        <div class="tag-group">
                            <h4>Thể loại</h4>
                            <div class="check-list">
                                @foreach ($tagsTheLoai as $tag)
                                    <label class="check-item">
                                        <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTags, true))>
                                        {{ $tag->ten_tag }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="tag-group">
                            <h4>Quốc gia</h4>
                            <div class="check-list">
                                @foreach ($tagsQuocGia as $tag)
                                    <label class="check-item">
                                        <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTags, true))>
                                        {{ $tag->ten_tag }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </aside>
            </div>

            <div class="form-actions">
                <a class="btn" href="{{ route('admin.phim.index') }}">Hủy</a>
                <button class="btn btn-primary" type="submit">{{ $phim->exists ? 'Cập nhật' : 'Thêm phim' }}</button>
            </div>
        </form>
    </section>
@endsection
