<style>
    .admin-form { max-width: 920px; margin: 0 auto; } .form-head, .form-actions { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; } .form-head h2 { margin: 0; font-size: 22px; }
    .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; padding: 20px; background: #fff; border: 1px solid #e5e7eb; }
    .field { display: grid; gap: 7px; } .field.full { grid-column: 1 / -1; } .field label { font-weight: 800; } .field input, .field select, .field textarea { width: 100%; padding: 10px 11px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; } .field textarea { min-height: 100px; resize: vertical; }
    .check { display: flex; align-items: center; gap: 9px; min-height: 43px; } .check input { width: auto; } .readonly { padding: 11px; background: #f1f5f9; border-radius: 6px; font-weight: 800; }
    .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 8px 14px; border: 0; border-radius: 6px; background: #e5e7eb; color: #111827; font-weight: 800; text-decoration: none; cursor: pointer; } .btn-primary { background: #f5b301; } .form-actions { justify-content: flex-end; margin-top: 18px; }
    @media (max-width: 760px) { .form-grid { grid-template-columns: 1fr; } .field.full { grid-column: auto; } }
</style>
<section class="admin-form"><div class="form-head"><h2>{{ $title }}</h2><a class="btn" href="{{ route('admin.magiamgia.index') }}">Quay lại</a></div>
<form method="POST" action="{{ $action }}">@csrf @if ($method !== 'POST') @method($method) @endif
    <div class="form-grid">
        <div class="field"><label for="ma_giam_gia">Mã giảm giá *</label><input id="ma_giam_gia" name="ma_giam_gia" maxlength="60" value="{{ old('ma_giam_gia', $maGiamGia->ma_giam_gia) }}" style="text-transform:uppercase" required></div>
        <div class="field"><label for="ten_chuong_trinh">Tên chương trình *</label><input id="ten_chuong_trinh" name="ten_chuong_trinh" value="{{ old('ten_chuong_trinh', $maGiamGia->ten_chuong_trinh) }}" required></div>
        <div class="field full">
            <label for="doi_tuong">Đối tượng áp dụng *</label>
            <select id="doi_tuong" name="doi_tuong" aria-describedby="doi-tuong-hint" required>
                @foreach (\App\Models\VeGiamGia::DOI_TUONG as $value => $label)
                    <option value="{{ $value }}" @selected(old('doi_tuong', $maGiamGia->doi_tuong ?? 'tat_ca') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <small id="doi-tuong-hint">Khách có tài khoản được nhận diện qua đăng nhập online hoặc tra cứu tài khoản tại quầy. Khách tại quầy chưa xác định tài khoản và khách vãng lai online là hai nhóm riêng.</small>
            @error('doi_tuong')<small style="color:#b91c1c">{{ $message }}</small>@enderror
        </div>
        <div class="field full" id="hang-khach-hang-field">
            <label for="hang_khach_hang_id">Hạng khách hàng *</label>
            <select id="hang_khach_hang_id" name="hang_khach_hang_id">
                <option value="">Chọn hạng khách hàng</option>
                @foreach ($hangKhachHangs as $hang)
                    <option value="{{ $hang->id }}" @selected((string) old('hang_khach_hang_id', $maGiamGia->hang_khach_hang_id) === (string) $hang->id)>Hạng {{ $hang->ten_hang }}{{ $hang->dang_hoat_dong ? '' : ' (đã tắt)' }}</option>
                @endforeach
            </select>
            <small>Chỉ áp dụng cho đúng hạng được chọn, kể cả khi khách mua tại quầy.</small>
            @error('hang_khach_hang_id')<small style="color:#b91c1c">{{ $message }}</small>@enderror
        </div>
        <div class="field"><label for="loai_giam">Loại giảm *</label><select id="loai_giam" name="loai_giam" required><option value="phan_tram" @selected(old('loai_giam', $maGiamGia->loai_giam) === 'phan_tram')>Phần trăm</option><option value="so_tien" @selected(old('loai_giam', $maGiamGia->loai_giam) === 'so_tien')>Số tiền</option></select></div>
        <div class="field"><label for="gia_tri_giam">Giá trị giảm *</label><input id="gia_tri_giam" type="number" min="1" name="gia_tri_giam" value="{{ old('gia_tri_giam', $maGiamGia->gia_tri_giam) }}" required></div>
        <div class="field" id="giam-toi-da-field"><label for="giam_toi_da">Giảm tối đa</label><input id="giam_toi_da" type="number" min="0" name="giam_toi_da" value="{{ old('giam_toi_da', $maGiamGia->giam_toi_da) }}"></div>
        <div class="field"><label for="don_hang_toi_thieu">Đơn hàng tối thiểu *</label><input id="don_hang_toi_thieu" type="number" min="0" name="don_hang_toi_thieu" value="{{ old('don_hang_toi_thieu', $maGiamGia->don_hang_toi_thieu ?? 0) }}" required></div>
        <div class="field"><label for="so_luong">Số lượng</label><input id="so_luong" type="number" min="1" name="so_luong" value="{{ old('so_luong', $maGiamGia->so_luong) }}" placeholder="Không giới hạn"></div>
        <div class="field"><label class="check"><input type="checkbox" name="dang_hoat_dong" value="1" @checked(old('dang_hoat_dong', $maGiamGia->dang_hoat_dong))> Đang hoạt động</label></div>
        <div class="field"><label for="bat_dau_luc">Bắt đầu lúc</label><input id="bat_dau_luc" type="datetime-local" name="bat_dau_luc" value="{{ old('bat_dau_luc', $maGiamGia->bat_dau_luc?->format('Y-m-d\TH:i')) }}"></div>
        <div class="field"><label for="ket_thuc_luc">Kết thúc lúc</label><input id="ket_thuc_luc" type="datetime-local" name="ket_thuc_luc" value="{{ old('ket_thuc_luc', $maGiamGia->ket_thuc_luc?->format('Y-m-d\TH:i')) }}"></div>
        @if ($maGiamGia->exists)<div class="field full"><label>Lượt sử dụng</label><div class="readonly">Đã dùng {{ $maGiamGia->so_luong_da_dung }}{{ $maGiamGia->so_luong === null ? ' (không giới hạn)' : '/' . $maGiamGia->so_luong }}</div></div>@endif
        <div class="field full"><label for="mo_ta">Mô tả</label><textarea id="mo_ta" name="mo_ta">{{ old('mo_ta', $maGiamGia->mo_ta) }}</textarea></div>
    </div><div class="form-actions"><a class="btn" href="{{ route('admin.magiamgia.index') }}">Hủy</a><button class="btn btn-primary" type="submit">{{ $submitLabel }}</button></div>
</form></section>
@push('scripts')<script>
    (() => {
        const target = document.getElementById('doi_tuong');
        const rankField = document.getElementById('hang-khach-hang-field');
        const rank = document.getElementById('hang_khach_hang_id');
        const toggle = () => {
            const needsRank = target.value === 'hang_thanh_vien';
            rankField.hidden = !needsRank;
            rankField.style.display = needsRank ? '' : 'none';
            rank.disabled = !needsRank;
            rank.required = needsRank;
        };
        target.addEventListener('change', toggle);
        toggle();
    })();
    (() => { const type = document.getElementById('loai_giam'); const maxField = document.getElementById('giam-toi-da-field'); const toggle = () => { maxField.hidden = type.value !== 'phan_tram'; }; type.addEventListener('change', toggle); toggle(); })();
</script>@endpush
