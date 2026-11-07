@extends('layouts.admin')

@section('title', 'Suất chiếu chi nhánh')
@section('page_title', 'Suất chiếu theo chi nhánh')

@push('styles')
<style>
    .branch-showtime-page {
        width: min(1180px, 100%);
        margin: 0 auto;
    }
    .branch-head {
        display: flex;
        justify-content: space-between;
        gap: 16px;
        align-items: flex-start;
        margin-bottom: 18px;
    }
    .branch-title {
        display: grid;
        gap: 6px;
    }
    .branch-title h2 {
        margin: 0;
        font-size: 22px;
    }
    .branch-title small {
        color: #6b7280;
        font-weight: 800;
    }
    .head-actions,
    .room-actions,
    .filter-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .filter-row {
        margin-bottom: 18px;
        padding: 12px;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 18px 45px rgba(15, 23, 42, .08);
    }
    .filter-row input,
    .filter-row select {
        width: 180px;
        padding: 0 10px;
    }
    .range-presets,
    .date-overview {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .date-overview {
        margin: -4px 0 18px;
    }
    .date-chip {
        display: grid;
        gap: 4px;
        min-width: 118px;
        padding: 10px 12px;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #fff;
        color: #111827;
        text-decoration: none;
        box-shadow: 0 10px 28px rgba(15, 23, 42, .06);
    }
    .date-chip strong {
        font-size: 14px;
    }
    .date-chip small {
        color: #64748b;
        font-weight: 900;
    }
    .date-chip.has-showtime {
        border-color: #f5b301;
        background: #fffbeb;
    }
    .range-total {
        font-weight: 900;
        color: #374151;
    }
    .bulk-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin: 0;
        padding: 12px;
        border: 1px solid #fee2e2;
        border-radius: 8px;
        background: #fff7f7;
    }
    .bulk-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .bulk-summary {
        color: #7f1d1d;
        font-weight: 900;
    }
    .room-panel:not(.bulk-mode) .bulk-only {
        display: none !important;
    }
    .bulk-check {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        width: fit-content;
        padding: 6px 8px;
        border-radius: 8px;
        background: #fff;
        color: #991b1b;
        font-size: 12px;
        font-weight: 900;
    }
    .bulk-check input {
        width: 16px;
        height: 16px;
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
        text-decoration: none;
        font-weight: 900;
        cursor: pointer;
    }
    .btn-primary { background: #f5b301; }
    .btn-danger { background: #ef4444; color: #fff; }
    .btn-dark { background: #374151; color: #fff; }
    .room-list {
        display: grid;
        gap: 16px;
    }
    .room-panel {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 18px 45px rgba(15, 23, 42, .08);
        overflow: hidden;
    }
    .room-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 34px;
        gap: 12px;
        align-items: center;
        padding: 16px 18px;
        border-bottom: 1px solid #e5e7eb;
        background: #f8fafc;
        cursor: pointer;
        position: relative;
    }
    .room-head::after {
        content: "▶";
        position: absolute;
        right: 14px;
        top: 18px;
        font-size: 18px;
        font-weight: 900;
        transition: transform .16s ease;
    }
    .room-panel.open .room-head::after {
        transform: rotate(90deg);
    }
    .room-head::after {
        content: ">" !important;
        position: static !important;
        display: inline-grid;
        place-items: center;
        width: 34px;
        height: 34px;
        justify-self: end;
    }
    .room-name {
        display: grid;
        gap: 4px;
    }
    .room-name strong {
        font-size: 17px;
    }
    .room-name small {
        color: #6b7280;
        font-weight: 800;
    }
    .room-status {
        display: inline-flex;
        width: fit-content;
        padding: 5px 9px;
        border-radius: 999px;
        background: #dcfce7;
        color: #166534;
        font-size: 12px;
        font-weight: 900;
    }
    .room-status.off {
        background: #fee2e2;
        color: #991b1b;
    }
    .room-head .room-actions {
        display: none;
    }
    .room-body-actions {
        display: none;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 14px 18px 0;
    }
    .room-panel.open .room-body-actions {
        display: flex;
    }
    .showtime-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .room-panel:not(.open) .showtime-table,
    .room-panel:not(.open) .empty-room {
        display: none;
    }
    .room-panel.open .showtime-table,
    .room-panel.open .showtime-table tbody,
    .room-panel.open .showtime-table tr,
    .room-panel.open .showtime-table td {
        display: block;
    }
    .room-panel.open .showtime-table thead {
        display: none;
    }
    .room-panel.open .showtime-table tbody {
        padding: 16px 18px;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .room-panel.open .showtime-table tr {
        width: 190px;
        min-height: 168px;
        border: 1px solid #dbeafe;
        border-radius: 8px;
        background: #eef4ff;
        overflow: hidden;
    }
    .room-panel.open .showtime-table tr.showtime-past {
        border-color: #e5e7eb;
        background: #f3f4f6;
        opacity: .68;
    }
    .room-panel.open .showtime-table tr.showtime-current {
        border-color: #fbbf24;
        background: #fffbeb;
    }
    .room-panel.open .showtime-table td {
        padding: 7px 10px !important;
        border: 0 !important;
    }
    .room-panel.open .showtime-table td:nth-child(2) {
        color: #111827 !important;
        font-size: 18px;
        font-weight: 900 !important;
    }
    .room-panel.open .showtime-table td:nth-child(3),
    .room-panel.open .showtime-table td:nth-child(4) {
        color: #475569 !important;
        font-size: 12px;
    }
    .room-panel.open .showtime-table td:last-child {
        padding-top: 8px !important;
    }
    .room-panel.open .showtime-table td:last-child .room-actions {
        display: flex;
        flex-wrap: nowrap;
        gap: 8px;
    }
    .room-panel.open .showtime-table td:last-child form {
        margin: 0;
    }
    .room-panel.open .showtime-table td:last-child .btn {
        min-width: 70px !important;
        min-height: 34px !important;
        padding: 7px 10px !important;
    }
    .btn-disabled {
        opacity: .55;
        cursor: not-allowed !important;
        box-shadow: none !important;
        transform: none !important;
    }
    .past-badge {
        display: inline-flex;
        width: fit-content;
        margin-top: 3px;
        padding: 3px 7px;
        border-radius: 999px;
        background: #e5e7eb;
        color: #475569 !important;
        font-size: 11px !important;
        font-weight: 900;
    }
    .current-badge {
        display: inline-flex;
        width: fit-content;
        margin-top: 3px;
        padding: 3px 7px;
        border-radius: 999px;
        background: #fef3c7;
        color: #92400e !important;
        font-size: 11px !important;
        font-weight: 900;
    }
    .showtime-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 60;
        display: none;
        place-items: center;
        padding: 18px;
        background: rgba(15, 23, 42, .56);
    }
    .showtime-modal-backdrop.open {
        display: grid;
    }
    .showtime-modal {
        width: min(520px, 100%);
        overflow: hidden;
        border: 1px solid #fed7aa;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 26px 70px rgba(15, 23, 42, .26);
    }
    .showtime-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 18px 20px;
        border-bottom: 1px solid #fed7aa;
        background: #fff7ed;
    }
    .showtime-modal-head h3 {
        margin: 0;
        color: #9a3412;
        font-size: 18px;
    }
    .showtime-modal-close {
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 8px;
        background: #ffedd5;
        color: #9a3412;
        font-size: 20px;
        font-weight: 900;
        cursor: pointer;
    }
    .showtime-modal-body {
        display: grid;
        gap: 12px;
        padding: 18px 20px;
    }
    .showtime-modal-body p {
        margin: 0;
        color: #374151;
        font-weight: 800;
    }
    .showtime-delete-summary {
        display: grid;
        gap: 6px;
        padding: 12px 14px;
        border: 1px solid #fed7aa;
        border-radius: 8px;
        background: #fffbeb;
    }
    .showtime-delete-summary strong {
        color: #111827;
    }
    .showtime-delete-summary small {
        color: #6b7280;
        font-weight: 800;
    }
    .showtime-modal-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 0 20px 20px;
    }
    .showtime-table th,
    .showtime-table td {
        padding: 13px 16px;
        border-bottom: 1px solid #f1f5f9;
        text-align: left;
        font-weight: 800;
    }
    .showtime-table th {
        color: #64748b;
        background: #fff;
        font-size: 12px;
        text-transform: uppercase;
    }
    .movie-cell,
    .meta-cell {
        display: grid;
        gap: 4px;
    }
    .movie-cell small,
    .meta-cell small {
        color: #6b7280;
        font-size: 12px;
    }
    .empty-room {
        padding: 20px 18px;
        color: #6b7280;
        font-weight: 800;
    }
    @media (max-width: 900px) {
        .branch-head,
        .room-head {
            align-items: stretch;
            flex-direction: column;
        }
        .showtime-table {
            display: block;
            overflow-x: auto;
        }
    }
</style>
@endpush

@section('content')
    @php
        $tuNgay = $tuNgay ?? $ngayChieu;
        $denNgay = $denNgay ?? $ngayChieu;
        $tongSuatTrongKhoang = $chiNhanh->phongChieus->sum(fn ($phong) => $phong->suatChieus->count());
        $homNay = \Carbon\Carbon::today()->format('Y-m-d');
        $ngayBatDau = \Carbon\Carbon::parse($tuNgay);
        $ngayKetThuc = \Carbon\Carbon::parse($denNgay);
        $soNgay = $ngayBatDau->diffInDays($ngayKetThuc) + 1;
        $ngayTrongKhoang = collect(range(0, $soNgay - 1))->map(function ($offset) use ($ngayBatDau, $chiNhanh) {
            $ngay = $ngayBatDau->copy()->addDays($offset);
            $ngayKey = $ngay->format('Y-m-d');
            $tong = $chiNhanh->phongChieus->sum(fn ($phong) => $phong->suatChieus
                ->filter(fn ($suat) => \Carbon\Carbon::parse($suat->ngay_chieu)->format('Y-m-d') === $ngayKey)
                ->count());

            return [
                'key' => $ngayKey,
                'label' => $ngay->format('d/m'),
                'thu' => $ngay->isoFormat('ddd'),
                'tong' => $tong,
            ];
        });
    @endphp

    <section class="branch-showtime-page">
        <div class="showtime-modal-backdrop" id="delete-showtime-modal">
            <div class="showtime-modal" role="dialog" aria-modal="true" aria-labelledby="delete-showtime-title">
                <div class="showtime-modal-head">
                    <h3 id="delete-showtime-title">Xóa suất chiếu</h3>
                    <button class="showtime-modal-close" type="button" data-cancel-delete-showtime>×</button>
                </div>
                <div class="showtime-modal-body">
                    <p>Bạn muốn xóa suất chiếu này?</p>
                    <div class="showtime-delete-summary">
                        <strong id="delete-showtime-movie"></strong>
                        <small id="delete-showtime-time"></small>
                    </div>
                </div>
                <div class="showtime-modal-actions">
                    <button class="btn" type="button" data-cancel-delete-showtime>Hủy</button>
                    <button class="btn btn-danger" type="button" id="confirm-delete-showtime">Xóa suất</button>
                </div>
            </div>
        </div>

        <div class="branch-head">
            <div class="branch-title">
                <h2>{{ $chiNhanh->ten_chi_nhanh }}</h2>
                <small>{{ $chiNhanh->khuVuc?->ten_khu_vuc ?: 'Chưa gắn khu vực' }} - {{ $chiNhanh->dia_chi }}</small>
            </div>
            <div class="head-actions">
                <a class="btn" href="{{ route('admin.suatchieu.index', ['ngay_chieu' => $tuNgay]) }}">Quay lại</a>
                <a class="btn btn-dark" href="{{ route('admin.chinhanh.edit', $chiNhanh) }}">Sửa chi nhánh</a>
            </div>
        </div>

        <form class="filter-row" method="GET" action="{{ route('admin.suatchieu.chinhanh', $chiNhanh) }}">
            <label for="tu_ngay">Từ ngày</label>
            <input id="tu_ngay" type="date" name="tu_ngay" value="{{ $tuNgay }}">
            <label for="den_ngay">Đến ngày</label>
            <input id="den_ngay" type="date" name="den_ngay" value="{{ $denNgay }}">
            <label for="trang_thai_suat">Trạng thái</label>
            <select id="trang_thai_suat" name="trang_thai_suat">
                <option value="" @selected($trangThaiSuat === '')>Tất cả</option>
                <option value="da_chieu" @selected($trangThaiSuat === 'da_chieu')>Đã chiếu</option>
                <option value="dang_chieu" @selected($trangThaiSuat === 'dang_chieu')>Đang chiếu</option>
                <option value="sap_chieu" @selected($trangThaiSuat === 'sap_chieu')>Sắp chiếu</option>
            </select>
            <button class="btn btn-dark" type="submit">Lọc</button>
            <div class="range-presets">
                <a class="btn" href="{{ route('admin.suatchieu.chinhanh', ['chiNhanh' => $chiNhanh, 'tu_ngay' => $homNay, 'den_ngay' => \Carbon\Carbon::parse($homNay)->addDays(6)->format('Y-m-d'), 'trang_thai_suat' => $trangThaiSuat]) }}">7 ngày tới</a>
                <a class="btn" href="{{ route('admin.suatchieu.chinhanh', ['chiNhanh' => $chiNhanh, 'tu_ngay' => $homNay, 'den_ngay' => \Carbon\Carbon::parse($homNay)->addDays(13)->format('Y-m-d'), 'trang_thai_suat' => $trangThaiSuat]) }}">14 ngày</a>
                <a class="btn" href="{{ route('admin.suatchieu.chinhanh', ['chiNhanh' => $chiNhanh, 'tu_ngay' => $homNay, 'den_ngay' => \Carbon\Carbon::parse($homNay)->addDays(29)->format('Y-m-d'), 'trang_thai_suat' => $trangThaiSuat]) }}">30 ngày</a>
            </div>
            <span class="range-total">{{ $tongSuatTrongKhoang }} suất trong khoảng</span>
        </form>

        <div class="date-overview">
            @foreach ($ngayTrongKhoang as $ngayTongQuan)
                <a class="date-chip {{ $ngayTongQuan['tong'] > 0 ? 'has-showtime' : '' }}" href="{{ route('admin.suatchieu.chinhanh', ['chiNhanh' => $chiNhanh, 'ngay_chieu' => $ngayTongQuan['key'], 'trang_thai_suat' => $trangThaiSuat]) }}">
                    <strong>{{ $ngayTongQuan['label'] }}</strong>
                    <small>{{ $ngayTongQuan['thu'] }} - {{ $ngayTongQuan['tong'] }} suất</small>
                </a>
            @endforeach
        </div>

        <div class="room-list">
            @forelse ($chiNhanh->phongChieus as $phong)
                <article class="room-panel {{ (string) ($openPhongId ?? '') === (string) $phong->id ? 'open' : '' }}">
                    <div class="room-head">
                        <div class="room-name">
                            <strong>{{ $phong->ten_phong }}</strong>
                            <small>Sức chứa: {{ $phong->suc_chua }} ghế - {{ $phong->suatChieus->count() }} suất trong khoảng</small>
                            <span class="room-status {{ $phong->trang_thai !== 'hoat_dong' ? 'off' : '' }}">
                                {{ $phong->trang_thai === 'hoat_dong' ? 'Hoạt động' : 'Bảo trì' }}
                            </span>
                        </div>
                        <div class="room-actions">
                            @if ($phong->trang_thai === 'hoat_dong' && $chiNhanh->trang_thai === 'hoat_dong')
                                <a class="btn btn-primary" href="{{ route('admin.suatchieu.create', ['chi_nhanh_id' => $chiNhanh->id, 'phong_chieu_id' => $phong->id, 'open_phong_id' => $phong->id, 'ngay_chieu' => $tuNgay, 'tu_ngay' => $tuNgay, 'den_ngay' => $denNgay, 'trang_thai_suat' => $trangThaiSuat]) }}">Thêm suất</a>
                            @endif
                        </div>
                    </div>

                    <div class="room-body-actions">
                        <form class="bulk-toolbar" method="POST" action="{{ route('admin.suatchieu.bulk_destroy') }}" data-room-bulk-form>
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="return_chi_nhanh_id" value="{{ $chiNhanh->id }}">
                            <input type="hidden" name="open_phong_id" value="{{ $phong->id }}">
                            <input type="hidden" name="tu_ngay" value="{{ $tuNgay }}">
                            <input type="hidden" name="den_ngay" value="{{ $denNgay }}">
                            <input type="hidden" name="trang_thai_suat" value="{{ $trangThaiSuat }}">
                            <div class="bulk-actions">
                                <button class="btn btn-danger" type="button" data-bulk-toggle>Xóa nhanh</button>
                                <button class="btn bulk-only" type="button" data-bulk-select-all>Chọn tất cả có thể xóa</button>
                                <button class="btn bulk-only" type="button" data-bulk-clear>Bỏ chọn</button>
                            </div>
                            <div class="bulk-actions bulk-only">
                                <span class="bulk-summary" data-bulk-summary>Đã chọn 0 suất</span>
                                <button class="btn btn-danger btn-disabled" type="submit" data-bulk-submit disabled>Xóa các suất đã chọn</button>
                            </div>
                        </form>
                        @if ($phong->trang_thai === 'hoat_dong' && $chiNhanh->trang_thai === 'hoat_dong')
                            <a class="btn btn-primary" href="{{ route('admin.suatchieu.create', ['chi_nhanh_id' => $chiNhanh->id, 'phong_chieu_id' => $phong->id, 'open_phong_id' => $phong->id, 'ngay_chieu' => $tuNgay, 'tu_ngay' => $tuNgay, 'den_ngay' => $denNgay, 'trang_thai_suat' => $trangThaiSuat]) }}">Thêm suất</a>
                        @endif
                    </div>

                    @if ($phong->suatChieus->isEmpty())
                        <div class="empty-room">Chưa có suất chiếu trong khoảng ngày này.</div>
                    @else
                        <table class="showtime-table">
                            <thead>
                                <tr>
                                    <th>Phim</th>
                                    <th style="width: 150px;">Giờ</th>
                                    <th style="width: 120px;">Giá vé</th>
                                    <th style="width: 160px;">Hiển thị</th>
                                    <th style="width: 160px;">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($phong->suatChieus as $suatChieu)
                                    @php
                                        $ngaySuatChieu = \Carbon\Carbon::parse($suatChieu->ngay_chieu)->format('Y-m-d');
                                        $batDauSuat = \Carbon\Carbon::parse($ngaySuatChieu . ' ' . $suatChieu->gio_bat_dau, 'Asia/Ho_Chi_Minh');
                                        $ketThucSuat = \Carbon\Carbon::parse($ngaySuatChieu . ' ' . $suatChieu->gio_ket_thuc, 'Asia/Ho_Chi_Minh');

                                        if ($ketThucSuat->lte($batDauSuat)) {
                                            $ketThucSuat->addDay();
                                        }

                                        $hienTai = \Carbon\Carbon::now('Asia/Ho_Chi_Minh');
                                        $dangChieu = $hienTai->gte($batDauSuat) && $hienTai->lte($ketThucSuat);
                                        $daChieuXong = $ketThucSuat->lt($hienTai);
                                        $khoaSua = $dangChieu || $suatChieu->ves_count > 0;
                                        $khoaXoa = $dangChieu || $suatChieu->ves_count > 0;
                                    @endphp
                                    <tr class="{{ $daChieuXong ? 'showtime-past' : ($dangChieu ? 'showtime-current' : '') }}">
                                        <td>
                                            <div class="movie-cell">
                                                <label class="bulk-check bulk-only">
                                                    <input type="checkbox" value="{{ $suatChieu->id }}" data-bulk-showtime @disabled($khoaXoa)>
                                                    Chọn xóa
                                                </label>
                                                <strong>{{ $suatChieu->phim?->ten_phim ?: 'Phim đã xóa' }}</strong>
                                                <small>Ngày {{ \Carbon\Carbon::parse($suatChieu->ngay_chieu)->format('d/m/Y') }}</small>
                                                <small>{{ $suatChieu->ves_count > 0 ? 'Đã có ' . $suatChieu->ves_count . ' vé' : 'Chưa có vé' }}</small>
                                                @if ($daChieuXong)
                                                    <small class="past-badge">Đã chiếu xong</small>
                                                @elseif ($dangChieu)
                                                    <small class="current-badge">Đang chiếu</small>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            {{ \Carbon\Carbon::parse($suatChieu->gio_bat_dau)->format('H:i') }}
                                            -
                                            {{ \Carbon\Carbon::parse($suatChieu->gio_ket_thuc)->format('H:i') }}
                                        </td>
                                        <td>
                                            {{ number_format($suatChieu->gia_ve_goc, 0, ',', '.') }}d
                                            <small>Đôi: {{ number_format($suatChieu->gia_ve_doi ?: ($suatChieu->gia_ve_goc * 2), 0, ',', '.') }}d</small>
                                        </td>
                                        <td>
                                            <div class="meta-cell">
                                                <strong>{{ $suatChieu->dinh_dang ?: '2D' }}</strong>
                                                <small>{{ $suatChieu->ngon_ngu_hien_thi ?: 'Phụ đề Việt' }}</small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="room-actions">
                                                @if ($khoaSua)
                                                    <button class="btn btn-primary btn-disabled" type="button" disabled>Sửa</button>
                                                @else
                                                    <a class="btn btn-primary" href="{{ route('admin.suatchieu.edit', ['suatChieu' => $suatChieu, 'chi_nhanh_id' => $chiNhanh->id, 'open_phong_id' => $phong->id, 'tu_ngay' => $tuNgay, 'den_ngay' => $denNgay, 'trang_thai_suat' => $trangThaiSuat]) }}">Sửa</a>
                                                @endif
                                                <form class="delete-showtime-form" method="POST" action="{{ route('admin.suatchieu.destroy', $suatChieu) }}" data-movie="{{ $suatChieu->phim?->ten_phim ?: 'Phim đã xóa' }}" data-time="{{ \Carbon\Carbon::parse($suatChieu->gio_bat_dau)->format('H:i') }} - {{ \Carbon\Carbon::parse($suatChieu->gio_ket_thuc)->format('H:i') }} ngày {{ \Carbon\Carbon::parse($suatChieu->ngay_chieu)->format('d/m/Y') }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="return_chi_nhanh_id" value="{{ $chiNhanh->id }}">
                                                    <input type="hidden" name="open_phong_id" value="{{ $phong->id }}">
                                                    <input type="hidden" name="ngay_chieu" value="{{ $ngaySuatChieu }}">
                                                    <input type="hidden" name="tu_ngay" value="{{ $tuNgay }}">
                                                    <input type="hidden" name="den_ngay" value="{{ $denNgay }}">
                                                    <input type="hidden" name="trang_thai_suat" value="{{ $trangThaiSuat }}">
                                                    <button class="btn btn-danger {{ $khoaXoa ? 'btn-disabled' : '' }}" type="submit" @disabled($khoaXoa)>Xóa</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </article>
            @empty
                <article class="room-panel">
                    <div class="empty-room">Chi nhánh này chưa có phòng chiếu.</div>
                </article>
            @endforelse
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const deleteShowtimeModal = document.getElementById('delete-showtime-modal');
    const deleteShowtimeMovie = document.getElementById('delete-showtime-movie');
    const deleteShowtimeTime = document.getElementById('delete-showtime-time');
    const confirmDeleteShowtimeButton = document.getElementById('confirm-delete-showtime');
    let pendingDeleteShowtimeForm = null;

    const deleteShowtimeTitle = document.getElementById('delete-showtime-title');
    if (deleteShowtimeTitle) {
        deleteShowtimeTitle.textContent = 'Xóa suất chiếu';
    }
    document.querySelectorAll('[data-cancel-delete-showtime]').forEach((button) => {
        button.textContent = button.classList.contains('showtime-modal-close') ? '×' : 'Hủy';
    });
    if (confirmDeleteShowtimeButton) {
        confirmDeleteShowtimeButton.textContent = 'Xóa suất';
    }
    const deleteShowtimePrompt = document.querySelector('.showtime-modal-body p');
    if (deleteShowtimePrompt) {
        deleteShowtimePrompt.textContent = 'Bạn muốn xóa suất chiếu này?';
    }

    function closeDeleteShowtimeModal() {
        pendingDeleteShowtimeForm = null;
        deleteShowtimeModal?.classList.remove('open');
    }

    function bulkCheckboxesFor(form) {
        return Array.from(form.closest('.room-panel')?.querySelectorAll('[data-bulk-showtime]') || []);
    }

    function selectedBulkShowtimeIds(form) {
        return bulkCheckboxesFor(form)
            .filter((checkbox) => checkbox.checked && !checkbox.disabled)
            .map((checkbox) => checkbox.value);
    }

    function updateBulkState(form) {
        const selectedCount = selectedBulkShowtimeIds(form).length;
        const bulkSummary = form.querySelector('[data-bulk-summary]');
        const bulkSubmitButton = form.querySelector('[data-bulk-submit]');

        if (bulkSummary) {
            bulkSummary.textContent = `Đã chọn ${selectedCount} suất`;
        }
        if (bulkSubmitButton) {
            bulkSubmitButton.disabled = selectedCount === 0;
            bulkSubmitButton.classList.toggle('btn-disabled', selectedCount === 0);
        }
    }

    document.querySelectorAll('[data-room-bulk-form]').forEach((form) => {
        const panel = form.closest('.room-panel');
        const bulkToggleButton = form.querySelector('[data-bulk-toggle]');
        const bulkSelectAllButton = form.querySelector('[data-bulk-select-all]');
        const bulkClearButton = form.querySelector('[data-bulk-clear]');
        const bulkCheckboxes = bulkCheckboxesFor(form);

        bulkToggleButton?.addEventListener('click', () => {
            panel?.classList.toggle('bulk-mode');
            if (!panel?.classList.contains('bulk-mode')) {
                bulkCheckboxes.forEach((checkbox) => {
                    checkbox.checked = false;
                });
            }
            updateBulkState(form);
        });

        bulkSelectAllButton?.addEventListener('click', () => {
            bulkCheckboxes.forEach((checkbox) => {
                if (!checkbox.disabled) {
                    checkbox.checked = true;
                }
            });
            updateBulkState(form);
        });

        bulkClearButton?.addEventListener('click', () => {
            bulkCheckboxes.forEach((checkbox) => {
                checkbox.checked = false;
            });
            updateBulkState(form);
        });

        bulkCheckboxes.forEach((checkbox) => {
            checkbox.addEventListener('change', () => updateBulkState(form));
        });

        form.addEventListener('submit', (event) => {
            const ids = selectedBulkShowtimeIds(form);
            form.querySelectorAll('input[name="suat_chieu_ids[]"]').forEach((input) => input.remove());

            if (ids.length === 0) {
                event.preventDefault();
                updateBulkState(form);
                return;
            }

            if (!confirm(`Xóa ${ids.length} suất chiếu đã chọn?`)) {
                event.preventDefault();
                return;
            }

            ids.forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'suat_chieu_ids[]';
                input.value = id;
                form.appendChild(input);
            });
        });
    });

    document.querySelectorAll('.room-panel').forEach((panel) => {
        const head = panel.querySelector('.room-head');

        head?.addEventListener('click', (event) => {
            if (event.target.closest('a, button, form')) {
                return;
            }

            panel.classList.toggle('open');
        });
    });

    document.querySelectorAll('.delete-showtime-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            const submitter = event.submitter;
            if (submitter?.disabled) {
                return;
            }

            pendingDeleteShowtimeForm = form;
            deleteShowtimeMovie.textContent = form.dataset.movie || 'Suất chiếu';
            deleteShowtimeTime.textContent = form.dataset.time || '';
            deleteShowtimeModal?.classList.add('open');
        });
    });

    document.querySelectorAll('[data-cancel-delete-showtime]').forEach((button) => {
        button.addEventListener('click', closeDeleteShowtimeModal);
    });

    deleteShowtimeModal?.addEventListener('click', (event) => {
        if (event.target === deleteShowtimeModal) {
            closeDeleteShowtimeModal();
        }
    });

    confirmDeleteShowtimeButton?.addEventListener('click', () => {
        if (!pendingDeleteShowtimeForm) {
            return;
        }

        const form = pendingDeleteShowtimeForm;
        pendingDeleteShowtimeForm = null;
        form.submit();
    });
</script>
@endpush
