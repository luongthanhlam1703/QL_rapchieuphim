<style>
    .admin-form { max-width: 900px; margin: 0 auto; }
    .form-head, .form-actions { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
    .form-head h2 { margin: 0; font-size: 22px; }
    .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; padding: 20px; background: #fff; border: 1px solid #e5e7eb; }
    .field { display: grid; gap: 7px; } .field.full { grid-column: 1 / -1; }
    .field label { font-weight: 800; }
    .field input, .field textarea { width: 100%; padding: 10px 11px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; }
    .field textarea { min-height: 110px; resize: vertical; }
    .check { display: flex; align-items: center; gap: 9px; min-height: 43px; } .check input { width: auto; }
    .hint { margin: 0; color: #64748b; font-size: 12px; }
    .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 8px 14px; border: 0; border-radius: 6px; background: #e5e7eb; color: #111827; font-weight: 800; text-decoration: none; cursor: pointer; }
    .btn-primary { background: #f5b301; } .form-actions { justify-content: flex-end; margin-top: 18px; }
    @media (max-width: 760px) { .form-grid { grid-template-columns: 1fr; } .field.full { grid-column: auto; } }
</style>
<section class="admin-form">
    <div class="form-head"><h2>{{ $title }}</h2><a class="btn" href="{{ route('admin.hang.index') }}">Quay lại</a></div>
    <form method="POST" action="{{ $action }}">@csrf @if ($method !== 'POST') @method($method) @endif
        <div class="form-grid">
            <div class="field"><label for="ma_hang">Mã hạng *</label><input id="ma_hang" name="ma_hang" value="{{ old('ma_hang', $hang->ma_hang) }}" required></div>
            <div class="field"><label for="ten_hang">Tên hạng *</label><input id="ten_hang" name="ten_hang" value="{{ old('ten_hang', $hang->ten_hang) }}" required></div>
            <div class="field"><label for="muc_chi_tieu_tu">Chi tiêu từ *</label><input id="muc_chi_tieu_tu" type="number" min="0" name="muc_chi_tieu_tu" value="{{ old('muc_chi_tieu_tu', $hang->muc_chi_tieu_tu) }}" required></div>
            <div class="field"><label for="muc_chi_tieu_den">Chi tiêu đến</label><input id="muc_chi_tieu_den" type="number" min="0" name="muc_chi_tieu_den" value="{{ old('muc_chi_tieu_den', $hang->muc_chi_tieu_den) }}"><p class="hint">Để trống nếu không giới hạn.</p></div>
            <div class="field"><label for="giam_gia_dau_thang_phan_tram">Giảm đơn đầu tháng (%) *</label><input id="giam_gia_dau_thang_phan_tram" type="number" min="0" max="100" name="giam_gia_dau_thang_phan_tram" value="{{ old('giam_gia_dau_thang_phan_tram', $hang->giam_gia_dau_thang_phan_tram) }}" required></div>
            <div class="field"><label for="giam_gia_dau_thang_toi_da">Giảm tối đa</label><input id="giam_gia_dau_thang_toi_da" type="number" min="0" name="giam_gia_dau_thang_toi_da" value="{{ old('giam_gia_dau_thang_toi_da', $hang->giam_gia_dau_thang_toi_da) }}"><p class="hint">Để trống nếu không giới hạn.</p></div>
            <div class="field"><label for="thu_tu">Thứ tự *</label><input id="thu_tu" type="number" name="thu_tu" value="{{ old('thu_tu', $hang->thu_tu) }}" required></div>
            <div class="field"><label class="check"><input type="checkbox" name="dang_hoat_dong" value="1" @checked(old('dang_hoat_dong', $hang->dang_hoat_dong))> Đang hoạt động</label></div>
            <div class="field full"><label for="mo_ta">Mô tả</label><textarea id="mo_ta" name="mo_ta">{{ old('mo_ta', $hang->mo_ta) }}</textarea></div>
        </div>
        <div class="form-actions"><a class="btn" href="{{ route('admin.hang.index') }}">Hủy</a><button class="btn btn-primary" type="submit">{{ $submitLabel }}</button></div>
    </form>
</section>
