@extends('layouts.admin')

@section('title', $suatChieu->exists ? 'Sửa suất chiếu' : 'Thêm suất chiếu')
@section('page_title', 'Quản lý suất chiếu')

@push('styles')
<style>
    .showtime-form-page {
        width: min(980px, 100%);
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
        min-height: 38px;
        padding: 8px 14px;
        border: 0;
        border-radius: 8px;
        background: #eef2f7;
        color: #111827;
        text-decoration: none;
        font-weight: 900;
        cursor: pointer;
    }
    .btn-primary { background: #f5b301; }
    .form-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 300px;
        gap: 18px;
        align-items: start;
    }
    .form-panel {
        display: grid;
        gap: 14px;
        padding: 18px;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 18px 45px rgba(15, 23, 42, .08);
    }
    .form-panel h3 {
        margin: 0;
        font-size: 16px;
    }
    .field-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    .field {
        display: grid;
        gap: 6px;
    }
    .field.full { grid-column: 1 / -1; }
    label {
        color: #374151;
        font-size: 14px;
        font-weight: 900;
    }
    input,
    select,
    textarea {
        width: 100%;
        min-height: 40px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        padding: 9px 11px;
        color: #111827;
        font: inherit;
        font-weight: 700;
    }
    textarea {
        min-height: 132px;
        resize: vertical;
    }
    input:disabled,
    select:disabled {
        background: #f3f4f6;
        color: #6b7280;
    }
    .hint {
        color: #6b7280;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.45;
    }
    .lock-note {
        border-left: 4px solid #f5b301;
        padding: 12px;
        border-radius: 8px;
        background: #fffbeb;
        color: #92400e;
        font-weight: 800;
        line-height: 1.45;
    }
    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 18px;
    }
    @media (max-width: 900px) {
        .form-grid { grid-template-columns: 1fr; }
        .field-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    @php
        $ngayChieu = old('ngay_chieu', $suatChieu->ngay_chieu ? \Carbon\Carbon::parse($suatChieu->ngay_chieu)->format('Y-m-d') : now()->format('Y-m-d'));
        $gioBatDau = old('gio_bat_dau', $suatChieu->gio_bat_dau ? \Carbon\Carbon::parse($suatChieu->gio_bat_dau)->format('H:i') : '');
        $gioKetThuc = old('gio_ket_thuc', $suatChieu->gio_ket_thuc ? \Carbon\Carbon::parse($suatChieu->gio_ket_thuc)->format('H:i') : '');
        $phimDangChon = old('phim_id', $suatChieu->phim_id);
        $phongDangChon = old('phong_chieu_id', $suatChieu->phong_chieu_id);
        $phongTheoOld = $phongChieus->firstWhere('id', (int) $phongDangChon);
        $chiNhanhDangChon = old('chi_nhanh_id', $phongTheoOld?->chi_nhanh_id ?: $suatChieu->phongChieu?->chi_nhanh_id);
        $chiNhanhDangChon = old('return_chi_nhanh_id', $returnChiNhanhId ?? $chiNhanhDangChon);
        $chiNhanhDangChon = $chiNhanhDangChon ?: $chiNhanhs->first()?->id;
        $returnChiNhanhId = $returnChiNhanhId ?? null;
        $filterTuNgay = old('tu_ngay', $filterTuNgay ?? null);
        $filterDenNgay = old('den_ngay', $filterDenNgay ?? null);
        $filterTrangThaiSuat = old('trang_thai_suat', $filterTrangThaiSuat ?? null);
        $backQuery = array_filter([
            'tu_ngay' => $filterTuNgay,
            'den_ngay' => $filterDenNgay,
            'trang_thai_suat' => $filterTrangThaiSuat,
            'open_phong_id' => $openPhongId ?? null,
        ]);
        $backUrl = $returnChiNhanhId
            ? route('admin.suatchieu.chinhanh', ['chiNhanh' => $returnChiNhanhId, ...$backQuery])
            : route('admin.suatchieu.index');
    @endphp

    <section class="showtime-form-page">
        <div class="form-head">
            <h2>{{ $suatChieu->exists ? 'Sửa suất chiếu' : 'Thêm suất chiếu mới' }}</h2>
            <a class="btn" href="{{ $backUrl }}">Quay lai</a>
        </div>

        <form method="POST" action="{{ $action }}">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif
            @if ($returnChiNhanhId ?? null)
                <input type="hidden" name="return_chi_nhanh_id" value="{{ $returnChiNhanhId }}">
            @endif
            @if ($openPhongId ?? null)
                <input type="hidden" name="open_phong_id" value="{{ $openPhongId }}">
            @endif
            @if ($filterTuNgay)
                <input type="hidden" name="tu_ngay" value="{{ $filterTuNgay }}">
            @endif
            @if ($filterDenNgay)
                <input type="hidden" name="den_ngay" value="{{ $filterDenNgay }}">
            @endif
            @if ($filterTrangThaiSuat)
                <input type="hidden" name="trang_thai_suat" value="{{ $filterTrangThaiSuat }}">
            @endif

            @if ($daCoVe)
                <input type="hidden" name="phim_id" value="{{ $phimDangChon }}">
                <input type="hidden" name="phong_chieu_id" value="{{ $phongDangChon }}">
                <input type="hidden" name="ngay_chieu" value="{{ $ngayChieu }}">
                <input type="hidden" name="gio_bat_dau" value="{{ $gioBatDau }}">
                <input type="hidden" name="gio_ket_thuc" value="{{ $gioKetThuc }}">
            @endif

            <div class="form-grid">
                <div class="form-panel">
                    <h3>Thong tin lap lich</h3>
                    <div class="field-grid">
                        <div class="field full">
                            <label>Phim *</label>
                            <select id="phim_id" name="phim_id" required @disabled($daCoVe)>
                                <option value="">Chọn phim</option>
                                @foreach ($phims as $phim)
                                    <option value="{{ $phim->id }}" data-thoi-luong="{{ $phim->thoi_luong }}" @selected((string) $phimDangChon === (string) $phim->id)>
                                        {{ $phim->ten_phim }} - {{ $phim->thoi_luong }} phut
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label>Chi nhanh *</label>
                            <select id="chi_nhanh_id" name="chi_nhanh_id" @disabled($daCoVe)>
                                <option value="">Chọn chi nhánh</option>
                                @foreach ($chiNhanhs as $chiNhanh)
                                    <option value="{{ $chiNhanh->id }}" @selected((string) $chiNhanhDangChon === (string) $chiNhanh->id)>
                                        {{ $chiNhanh->ten_chi_nhanh }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="hint">Chi nhánh chỉ dùng để lọc phòng, không lưu trực tiếp vào suất chiếu.</span>
                        </div>

                        <div class="field">
                            <label>Phòng chiếu *</label>
                            <select id="phong_chieu_id" name="phong_chieu_id" required @disabled($daCoVe)>
                                <option value="">Chọn phòng</option>
                                @foreach ($phongChieus as $phong)
                                    <option
                                        value="{{ $phong->id }}"
                                        data-chi-nhanh-id="{{ $phong->chi_nhanh_id }}"
                                        data-trang-thai="{{ $phong->trang_thai }}"
                                        @selected((string) $phongDangChon === (string) $phong->id)
                                    >
                                        {{ $phong->ten_phong }}{{ $phong->trang_thai !== 'hoat_dong' ? ' - bảo trì' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label>Ngày chiếu *</label>
                            <input type="date" name="ngay_chieu" value="{{ $ngayChieu }}" required @disabled($daCoVe)>
                        </div>

                        <div class="field">
                            <label>Gio bat dau *</label>
                            <input id="gio_bat_dau" type="time" name="gio_bat_dau" value="{{ $gioBatDau }}" required @disabled($daCoVe)>
                        </div>

                        <div class="field">
                            <label>Gio ket thuc *</label>
                            <input id="gio_ket_thuc" type="time" name="gio_ket_thuc" value="{{ $gioKetThuc }}" required @disabled($daCoVe)>
                            <span class="hint">Tu dong goi y = gio bat dau + thoi luong phim + 15 phut don phong.</span>
                        </div>

                        <div class="field">
                            <label>Giá ghế thường (VND) *</label>
                            <input type="number" name="gia_ve_goc" min="0" step="1000" value="{{ old('gia_ve_goc', $suatChieu->gia_ve_goc) }}" required>
                        </div>
                        <div class="field">
                            <label>Giá ghế đôi (VND) *</label>
                            <input type="number" name="gia_ve_doi" min="0" step="1000" value="{{ old('gia_ve_doi', $suatChieu->gia_ve_doi ?: ((int) $suatChieu->gia_ve_goc * 2)) }}" required>
                        </div>
                    </div>
                </div>

                <aside class="form-panel">
                    <h3>Hien thi</h3>
                    @if ($daCoVe)
                        <div class="lock-note">
                            Suất chiếu đã có vé. Hệ thống chỉ cho sửa giá vé, định dạng, ngôn ngữ và ghi chú.
                        </div>
                    @endif

                    <div class="field">
                        <label>Dinh dang</label>
                        <select name="dinh_dang">
                            @foreach ($dinhDangs as $value => $label)
                                <option value="{{ $value }}" @selected(old('dinh_dang', $suatChieu->dinh_dang ?: '2D') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label>Ngon ngu hien thi</label>
                        <select name="ngon_ngu_hien_thi">
                            @foreach ($ngonNguHienThis as $value => $label)
                                <option value="{{ $value }}" @selected(old('ngon_ngu_hien_thi', $suatChieu->ngon_ngu_hien_thi ?: 'Phụ đề Việt') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label>Ghi chu</label>
                        <textarea name="ghi_chu" placeholder="Thong tin noi bo neu can">{{ old('ghi_chu', $suatChieu->ghi_chu) }}</textarea>
                    </div>
                </aside>
            </div>

            <div class="form-actions">
                <a class="btn" href="{{ $backUrl }}">Hủy</a>
                <button class="btn btn-primary" type="submit">{{ $suatChieu->exists ? 'Cập nhật' : 'Thêm suất chiếu' }}</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
    (() => {
        const phimSelect = document.getElementById('phim_id');
        const chiNhanhSelect = document.getElementById('chi_nhanh_id');
        const phongSelect = document.getElementById('phong_chieu_id');
        const gioBatDauInput = document.getElementById('gio_bat_dau');
        const gioKetThucInput = document.getElementById('gio_ket_thuc');

        function locPhongTheoChiNhanh() {
            if (!chiNhanhSelect || !phongSelect) return;

            const chiNhanhId = chiNhanhSelect.value;
            let selectedStillVisible = false;

            Array.from(phongSelect.options).forEach((option) => {
                if (!option.value) {
                    option.hidden = false;
                    option.disabled = false;
                    return;
                }

                const dungChiNhanh = option.dataset.chiNhanhId === chiNhanhId;
                const dangHoatDong = option.dataset.trangThai === 'hoat_dong';
                const hienThi = Boolean(chiNhanhId) && dungChiNhanh && dangHoatDong;

                option.hidden = !hienThi;
                option.disabled = !hienThi;

                if (option.selected && hienThi) {
                    selectedStillVisible = true;
                }
            });

            if (!selectedStillVisible && !phongSelect.disabled) {
                phongSelect.value = '';
            }
        }

        function goiYGioKetThuc() {
            if (!phimSelect || !gioBatDauInput || !gioKetThucInput || gioKetThucInput.disabled) return;

            const option = phimSelect.selectedOptions[0];
            const thoiLuong = Number(option?.dataset.thoiLuong || 0);
            const gioBatDau = gioBatDauInput.value;

            if (!thoiLuong || !gioBatDau) return;

            const [gio, phut] = gioBatDau.split(':').map(Number);
            const thoiDiem = new Date();
            thoiDiem.setHours(gio, phut + thoiLuong + 15, 0, 0);

            const gioKetThuc = String(thoiDiem.getHours()).padStart(2, '0');
            const phutKetThuc = String(thoiDiem.getMinutes()).padStart(2, '0');
            gioKetThucInput.value = `${gioKetThuc}:${phutKetThuc}`;
        }

        chiNhanhSelect?.addEventListener('change', locPhongTheoChiNhanh);
        phimSelect?.addEventListener('change', goiYGioKetThuc);
        gioBatDauInput?.addEventListener('change', goiYGioKetThuc);

        locPhongTheoChiNhanh();
    })();
</script>
@endpush
