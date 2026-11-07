@extends('layouts.admin')

@section('title', $chiNhanh->exists ? 'Sửa chi nhánh' : 'Thêm chi nhánh')
@section('page_title', 'Quản lý chi nhánh')

@push('styles')
<style>
    .branch-form-page {
        width: min(700px, calc(100vw - 205px));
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
    .form-panel {
        border-top: 1px solid #dedede;
        padding: 18px 0 4px;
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
        font-weight: 800;
        font-size: 14px;
    }
    input,
    select {
        width: 100%;
        border: 1px solid #cfcfcf;
        border-radius: 7px;
        padding: 10px 11px;
        font: inherit;
        font-weight: 600;
        background: #fff;
    }
    .hint {
        color: #666;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.35;
    }
    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 18px;
    }
    .room-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }
    .room-toolbar h3 {
        margin: 0;
        font-size: 16px;
    }
    .room-config {
        display: none;
        margin-bottom: 16px;
    }
    .room-config.open {
        display: block;
    }
    .seat-map {
        display: flex;
        justify-content: center;
        max-height: 460px;
        overflow: auto;
        padding: 8px 0 4px;
        border: 0;
        border-radius: 8px;
        background: #fff;
        user-select: none;
    }
    .seat-grid-row {
        display: grid;
        align-items: center;
        gap: 7px;
        width: max-content;
    }
    .seat-grid-row .seat-row-name {
        justify-self: center;
    }
    .seat-row {
        display: contents;
    }
    .seat-row-name {
        width: 24px;
        color: #64748b;
        font-size: 12px;
        font-weight: 900;
    }
    .seat-button {
        width: 34px;
        height: 34px;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: #f8fafc;
        color: #aab4c2;
        font-size: 11px;
        font-weight: 900;
        cursor: pointer;
    }
    .seat-button.bi_an {
        visibility: hidden;
        pointer-events: none;
    }
    .seat-button.thuong {
        border-color: #cfd8e3;
        background: #fff;
        color: #334155;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .06);
    }
    .seat-button.doi {
        width: 75px;
        border-color: #facc15;
        background: #facc15;
        color: #111827;
        grid-column: span 2;
    }
    .seat-button.selecting {
        outline: 3px solid rgba(250, 204, 21, .35);
    }
    .seat-tools {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .seat-mode {
        min-height: 34px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        padding: 0 12px;
        font-weight: 900;
        cursor: pointer;
    }
    .seat-mode.active {
        border-color: #f5b301;
        background: #fffbeb;
        color: #92400e;
    }
    .row-tool {
        width: 24px;
        height: 24px;
        border: 0;
        border-radius: 6px;
        background: #fff;
        font-weight: 900;
        cursor: pointer;
        justify-self: center;
    }
    .room-summary {
        color: #64748b;
        font-size: 12px;
        font-weight: 800;
    }
    .room-empty {
        padding: 18px;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        color: #64748b;
        text-align: center;
        font-weight: 800;
    }
    .room-designer {
        width: min(640px, 100%);
        margin: 0 auto;
    }
    .room-designer .field-grid {
        display: block;
    }
    .room-designer .field {
        margin-bottom: 12px;
    }
    .room-quick-row {
        display: flex;
        align-items: end;
        gap: 22px;
        margin: 6px 0 12px;
    }
    .room-quick-row .field {
        display: grid;
        gap: 6px;
        margin: 0;
    }
    .room-quick-row input {
        width: 72px !important;
    }
    .room-quick-row .btn {
        min-width: 108px !important;
        height: 40px;
    }
    .room-designer .form-actions {
        justify-content: center !important;
        gap: 28px !important;
        margin-top: 22px;
    }
    .warning-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 50;
        display: grid;
        place-items: center;
        padding: 24px;
        background: rgba(15, 23, 42, .42);
    }
    .warning-modal {
        width: min(560px, 100%);
        max-height: min(680px, calc(100vh - 48px));
        overflow: auto;
        border: 1px solid #fecaca;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 26px 70px rgba(15, 23, 42, .22);
    }
    .warning-modal-head {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: center;
        padding: 16px 18px;
        border-bottom: 1px solid #fee2e2;
        background: #fff7ed;
    }
    .warning-modal-head h3 {
        margin: 0;
        color: #9a3412;
        font-size: 17px;
    }
    .warning-modal-close {
        width: 34px;
        height: 34px;
        border: 0;
        border-radius: 8px;
        background: #ffedd5;
        color: #9a3412;
        font-weight: 900;
        cursor: pointer;
    }
    .warning-modal-body {
        display: grid;
        gap: 14px;
        padding: 18px;
    }
    .warning-room {
        display: grid;
        gap: 8px;
        padding: 13px;
        border: 1px solid #fee2e2;
        border-radius: 8px;
        background: #fffafa;
    }
    .warning-room strong {
        color: #991b1b;
    }
    .warning-room.is-success {
        border-color: #bbf7d0;
        background: #f0fdf4;
    }
    .warning-room.is-success strong {
        color: #166534;
    }
    .warning-room ul {
        display: grid;
        gap: 7px;
        margin: 0;
        padding-left: 20px;
    }
    .warning-room a {
        color: #b45309;
        font-weight: 900;
    }
    .warning-note {
        margin: 0;
        color: #6b7280;
        font-size: 13px;
        font-weight: 800;
        line-height: 1.45;
    }
    .delete-confirm-body {
        display: grid;
        gap: 8px;
        padding: 18px;
    }
    .delete-confirm-body p {
        margin: 0;
        color: #374151;
        font-weight: 800;
        line-height: 1.45;
    }
    .delete-confirm-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 0 18px 18px;
    }
    .delete-confirm-actions .btn-danger {
        background: #ef4444 !important;
        color: #fff !important;
    }
    @media (max-width: 760px) {
        .field-grid { grid-template-columns: 1fr; }
        .room-quick-row { align-items: stretch; flex-wrap: wrap; }
    }
</style>
@endpush

@section('content')
    @php
        $canhBaoPhong = session('canhBaoPhong', []);
        $phongDaLuu = old('phongs_json');

        if (! $phongDaLuu) {
            $phongDaLuu = $chiNhanh->phongChieus
                ->map(fn ($phong) => [
                    'id' => $phong->id,
                    'ten_phong' => $phong->ten_phong,
                    'so_do_ghe' => $phong->soDoGheChoTrinhSua(),
                ])
                ->values()
                ->toJson();
        }
    @endphp

    <section class="branch-form-page">
        @if (! empty($canhBaoPhong))
            <div class="warning-modal-backdrop" id="room-warning-modal">
                <div class="warning-modal" role="dialog" aria-modal="true" aria-labelledby="room-warning-title">
                    <div class="warning-modal-head">
                        <h3 id="room-warning-title">Phòng chưa thể cập nhật theo yêu cầu</h3>
                        <button class="warning-modal-close" type="button" data-close-room-warning>×</button>
                    </div>
                    <div class="warning-modal-body">
                        @foreach ($canhBaoPhong as $canhBao)
                            <div class="warning-room{{ ! empty($canhBao['thanh_cong']) ? ' is-success' : '' }}">
                                <strong>{{ $canhBao['tieu_de'] }}: {{ $canhBao['phong'] }}</strong>
                                @if (! empty($canhBao['suats']))
                                    <span>Vì phòng còn các suất chiếu chưa qua giờ:</span>
                                    <ul>
                                        @foreach ($canhBao['suats'] as $suat)
                                            <li>
                                                <a href="{{ $suat['url'] }}">
                                                    Ngày {{ $suat['ngay'] }}:
                                                    {{ $suat['da_chieu_xong'] }} đã chiếu xong,
                                                    {{ $suat['dang_chieu'] }} đang chiếu,
                                                    {{ $suat['sap_chieu'] }} sắp chiếu
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                                @if (! empty($canhBao['co_ve']))
                                    <span>Phòng này cũng đã có vé nên cần giữ dữ liệu lịch sử.</span>
                                @endif
                                @if (! empty($canhBao['ghi_chu']))
                                    <span>{{ $canhBao['ghi_chu'] }}</span>
                                @endif
                            </div>
                        @endforeach
                        <p class="warning-note">
                            Muốn xóa phòng, hãy vào từng ngày suất chiếu bên trên để xóa các suất chưa qua giờ chưa phát sinh vé, hoặc chờ các suất đó qua giờ.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <div class="warning-modal-backdrop" id="delete-room-modal" style="display: none;">
            <div class="warning-modal" role="dialog" aria-modal="true" aria-labelledby="delete-room-title">
                <div class="warning-modal-head">
                    <h3 id="delete-room-title">Xóa phòng chiếu</h3>
                    <button class="warning-modal-close" type="button" data-cancel-delete-room>×</button>
                </div>
                <div class="delete-confirm-body">
                    <p>Bạn có chắc muốn xóa phòng này khỏi chi nhánh?</p>
                    <p class="warning-note" id="delete-room-name"></p>
                </div>
                <div class="delete-confirm-actions">
                    <button class="btn" type="button" data-cancel-delete-room>Hủy</button>
                    <button class="btn btn-danger" type="button" id="confirm-delete-room">Xóa phòng</button>
                </div>
            </div>
        </div>

        <div class="form-head">
            <h2>{{ $chiNhanh->exists ? 'Sửa chi nhánh' : 'Thêm chi nhánh mới' }}</h2>
            <a class="btn" href="{{ route('admin.chinhanh.index') }}">Quay lai</a>
        </div>

        <form method="POST" action="{{ $action }}" id="branch-form">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif
            <input type="hidden" name="phongs_json" id="phongs-json" value="{{ $phongDaLuu }}">

            <div class="form-panel">
                <div class="field-grid">
                    <div class="field">
                        <label>Khu vuc</label>
                        <select name="khu_vuc_id">
                            <option value="">Chưa gắn khu vực</option>
                            @foreach ($khuVucs as $khuVuc)
                                <option value="{{ $khuVuc->id }}" @selected((string) old('khu_vuc_id', $chiNhanh->khu_vuc_id) === (string) $khuVuc->id)>{{ $khuVuc->ten_khu_vuc }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>Trạng thái *</label>
                        <select name="trang_thai" required>
                            @foreach ($trangThais as $value => $label)
                                <option value="{{ $value }}" @selected(old('trang_thai', $chiNhanh->trang_thai) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field full">
                        <label>Ten chi nhanh *</label>
                        <input name="ten_chi_nhanh" value="{{ old('ten_chi_nhanh', $chiNhanh->ten_chi_nhanh) }}" required>
                    </div>
                    <div class="field full">
                        <label>Địa chỉ *</label>
                        <input name="dia_chi" value="{{ old('dia_chi', $chiNhanh->dia_chi) }}" required>
                    </div>
                    <div class="field">
                        <label>So dien thoai</label>
                        <input name="so_dien_thoai" value="{{ old('so_dien_thoai', $chiNhanh->so_dien_thoai) }}" maxlength="15">
                    </div>
                </div>
            </div>

            <div class="form-panel">
                <div class="room-toolbar">
                    <h3>Phòng chiếu</h3>
                    <button class="btn btn-primary" id="open-room-config" type="button">+ Thêm phòng</button>
                </div>

                <div class="room-config" id="room-config">
                    <div class="room-designer">
                        <div class="field">
                            <label>Ten phong *</label>
                            <input id="room-name" placeholder="VD: Phòng 1">
                        </div>

                        <div class="room-quick-row">
                            <div class="field">
                                <label>So hang</label>
                                <input id="room-rows" type="number" min="1" max="26" value="4">
                            </div>
                            <div class="field">
                                <label>So cot</label>
                                <input id="room-cols" type="number" min="1" max="50" value="5">
                            </div>
                            <div class="field">
                                <button class="btn" id="generate-seat-map" type="button">Tao nhanh</button>
                            </div>
                        </div>

                        <div class="field">
                            <div class="seat-map" id="seat-map"></div>
                            <span class="hint"></span>
                        </div>

                        <div class="form-actions">
                            <button class="btn" id="cancel-room" type="button">Hủy</button>
                            <button class="btn btn-primary" id="save-room" type="button">Thêm phòng</button>
                        </div>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th style="width: 100px;">ID phong</th>
                            <th>Ten phong</th>
                            <th style="width: 170px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="room-list"></tbody>
                </table>
                <div class="room-empty" id="room-empty"></div>
            </div>

            <div class="form-actions">
                <a class="btn" href="{{ route('admin.chinhanh.index') }}">Hủy</a>
                <button class="btn btn-primary" type="submit">{{ $chiNhanh->exists ? 'Cập nhật' : 'Thêm chi nhánh' }}</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
    const phongsJsonInput = document.getElementById('phongs-json');
    const roomConfig = document.getElementById('room-config');
    const openRoomConfigButton = document.getElementById('open-room-config');
    const saveRoomButton = document.getElementById('save-room');
    const cancelRoomButton = document.getElementById('cancel-room');
    const generateSeatMapButton = document.getElementById('generate-seat-map');
    const roomNameInput = document.getElementById('room-name');
    const roomRowsInput = document.getElementById('room-rows');
    const roomColsInput = document.getElementById('room-cols');
    const roomList = document.getElementById('room-list');
    const roomEmpty = document.getElementById('room-empty');
    const seatMap = document.getElementById('seat-map');
    const roomWarningModal = document.getElementById('room-warning-modal');
    const deleteRoomModal = document.getElementById('delete-room-modal');
    const deleteRoomName = document.getElementById('delete-room-name');
    const confirmDeleteRoomButton = document.getElementById('confirm-delete-room');

    let rooms = [];
    let editingIndex = null;
    let seatLayout = [];
    let dragStart = null;
    let dragEnd = null;
    let mouseMoved = false;
    let pendingDeleteRoomIndex = null;

    try {
        rooms = JSON.parse(phongsJsonInput.value || '[]');
    } catch (error) {
        rooms = [];
    }

    const syncRoomsInput = () => {
        phongsJsonInput.value = JSON.stringify(rooms);
    };

    document.querySelectorAll('[data-close-room-warning]').forEach((button) => {
        button.addEventListener('click', () => roomWarningModal?.remove());
    });

    roomWarningModal?.addEventListener('click', (event) => {
        if (event.target === roomWarningModal) {
            roomWarningModal.remove();
        }
    });

    const closeDeleteRoomModal = () => {
        pendingDeleteRoomIndex = null;
        deleteRoomModal.style.display = 'none';
    };

    const openDeleteRoomModal = (index) => {
        pendingDeleteRoomIndex = index;
        deleteRoomName.textContent = rooms[index]?.ten_phong ? `Phòng: ${rooms[index].ten_phong}` : '';
        deleteRoomModal.style.display = 'grid';
    };

    document.querySelectorAll('[data-cancel-delete-room]').forEach((button) => {
        button.addEventListener('click', closeDeleteRoomModal);
    });

    deleteRoomModal.addEventListener('click', (event) => {
        if (event.target === deleteRoomModal) {
            closeDeleteRoomModal();
        }
    });

    confirmDeleteRoomButton.addEventListener('click', () => {
        if (pendingDeleteRoomIndex === null) {
            return;
        }

        rooms.splice(pendingDeleteRoomIndex, 1);
        syncRoomsInput();
        renderRooms();
        closeRoomForm();
        closeDeleteRoomModal();
    });

    const rowName = (rowIndex) => String.fromCharCode(65 + rowIndex);
    const seatSpan = (seat) => seat.loai_ghe === 'doi' ? 2 : 1;
    const cloneLayout = (layout) => (layout || []).map((row) => (row || []).map((seat) => ({
        loai_ghe: ['trong', 'thuong', 'doi', 'bi_an'].includes(seat.loai_ghe) ? seat.loai_ghe : 'trong',
    })));
    const defaultLayout = (rows = 4, cols = 5) => Array.from({ length: rows }, () => Array.from({ length: cols }, () => ({ loai_ghe: 'trong' })));
    const resizeLayout = (rows, cols) => {
        const current = cloneLayout(seatLayout);
        const next = [];

        for (let rowIndex = 0; rowIndex < rows; rowIndex++) {
            const sourceRow = current[rowIndex] || [];
            const row = [];

            for (let colIndex = 0; colIndex < cols; colIndex++) {
                row.push(sourceRow[colIndex] ? { ...sourceRow[colIndex] } : { loai_ghe: 'trong' });
            }

            next.push(row);
        }

        seatLayout = next;
        normalizeLayout();
    };
    const visualSeatCount = (layout) => layout.flat().reduce((total, seat) => {
        if (seat.loai_ghe === 'trong' || seat.loai_ghe === 'bi_an') {
            return total;
        }

        return total + seatSpan(seat);
    }, 0);

    const escapeHtml = (value) => String(value || '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    }[char]));

    const seatLabel = (rowIndex, cellIndex) => {
        const name = rowName(rowIndex);
        const seat = seatLayout[rowIndex][cellIndex] || { loai_ghe: 'trong' };
        let seatNumber = 1;

        for (let index = 0; index < cellIndex; index++) {
            if (seatLayout[rowIndex][index]?.loai_ghe !== 'bi_an') {
                seatNumber++;
            }
        }

        return `${name}${seatNumber}`;
    };

    const normalizeLayout = () => {
        seatLayout = seatLayout.map((row) => row.map((seat, index) => {
            if (seat.loai_ghe === 'doi' && row[index + 1]?.loai_ghe !== 'bi_an') {
                return { loai_ghe: 'thuong' };
            }

            if (seat.loai_ghe === 'bi_an' && row[index - 1]?.loai_ghe !== 'doi') {
                return { loai_ghe: 'trong' };
            }

            return seat;
        }));
    };

    const toggleSeat = (rowIndex, cellIndex) => {
        const row = seatLayout[rowIndex];

        if (! row || ! row[cellIndex]) {
            return;
        }

        if (row[cellIndex].loai_ghe === 'doi') {
            row[cellIndex] = { loai_ghe: 'thuong' };
            if (row[cellIndex + 1]?.loai_ghe === 'bi_an') {
                row[cellIndex + 1] = { loai_ghe: 'thuong' };
            }
        } else if (row[cellIndex].loai_ghe === 'thuong') {
            row[cellIndex] = { loai_ghe: 'trong' };
        } else {
            row[cellIndex] = { loai_ghe: 'thuong' };
        }

        renderSeatMap();
    };

    const makeCoupleSeat = (start, end) => {
        if (! start || ! end) {
            return;
        }

        if (start.row !== end.row) {
            alert('Ghe doi chi duoc keo ngang tren cung mot hang.');
            return;
        }

        const left = Math.min(start.cell, end.cell);
        const right = Math.max(start.cell, end.cell);

        if (right - left + 1 !== 2) {
            alert('Ghe doi chi duoc chon dung 2 o lien nhau.');
            return;
        }

        const row = seatLayout[start.row];

        if (! row[left] || ! row[right] || row[left].loai_ghe === 'doi' || row[right].loai_ghe === 'doi' || row[left].loai_ghe === 'bi_an' || row[right].loai_ghe === 'bi_an') {
            alert('Vi tri ghe doi khong hop le.');
            return;
        }

        row[left] = { loai_ghe: 'doi' };
        row[right] = { loai_ghe: 'bi_an' };
        renderSeatMap();
    };

    const setSingleSeat = (rowIndex, cellIndex, type) => {
        const row = seatLayout[rowIndex];

        if (! row || ! row[cellIndex]) {
            return;
        }

        if (row[cellIndex].loai_ghe === 'bi_an' && row[cellIndex - 1]?.loai_ghe === 'doi') {
            row[cellIndex - 1] = { loai_ghe: 'trong' };
        }

        if (row[cellIndex].loai_ghe === 'doi' && row[cellIndex + 1]?.loai_ghe === 'bi_an') {
            row[cellIndex + 1] = { loai_ghe: 'trong' };
        }

        row[cellIndex] = { loai_ghe: type };
    };

    const clearSelecting = () => {
        document.querySelectorAll('.seat-button.selecting').forEach((item) => item.classList.remove('selecting'));
    };

    const renderSeatMap = () => {
        seatMap.innerHTML = '';
        const maxCols = Math.max(...seatLayout.map((row) => row.length), 1);
        const grid = document.createElement('div');
        grid.className = 'seat-grid-row';
        grid.style.gridTemplateColumns = `24px 24px repeat(${maxCols}, 34px) 24px`;

        grid.appendChild(document.createElement('span'));
        grid.appendChild(document.createElement('span'));
        for (let col = 0; col < maxCols; col++) {
            const addColumn = document.createElement('button');
            addColumn.type = 'button';
            addColumn.className = 'row-tool';
            addColumn.textContent = '+';
            addColumn.addEventListener('click', () => {
                seatLayout.forEach((row, rowIndex) => setSingleSeat(rowIndex, col, 'thuong'));
                normalizeLayout();
                renderSeatMap();
            });
            grid.appendChild(addColumn);
        }
        grid.appendChild(document.createElement('span'));

        seatLayout.forEach((rowSeats, rowIndex) => {
            const rowNameLabel = document.createElement('span');
            rowNameLabel.className = 'seat-row-name';
            rowNameLabel.textContent = rowName(rowIndex);
            grid.appendChild(rowNameLabel);

            const removeRow = document.createElement('button');
            removeRow.type = 'button';
            removeRow.className = 'row-tool';
            removeRow.textContent = '-';
            removeRow.addEventListener('click', () => {
                seatLayout[rowIndex] = seatLayout[rowIndex].map(() => ({ loai_ghe: 'trong' }));
                renderSeatMap();
            });
            grid.appendChild(removeRow);

            for (let cellIndex = 0; cellIndex < maxCols; cellIndex++) {
                const seat = rowSeats[cellIndex] || { loai_ghe: 'trong' };
                if (seat.loai_ghe === 'bi_an') {
                    continue;
                }

                const button = document.createElement('button');
                button.type = 'button';
                button.className = `seat-button ${seat.loai_ghe}`;
                button.textContent = seatLabel(rowIndex, cellIndex);
                button.dataset.seatRow = rowIndex;
                button.dataset.seatCell = cellIndex;
                button.addEventListener('mousedown', () => {
                    dragStart = { row: rowIndex, cell: cellIndex };
                    dragEnd = dragStart;
                    mouseMoved = false;
                    clearSelecting();
                    button.classList.add('selecting');
                });
                button.addEventListener('mouseenter', () => {
                    if (! dragStart) {
                        return;
                    }

                    mouseMoved = true;
                    dragEnd = { row: rowIndex, cell: cellIndex };
                    clearSelecting();

                    if (dragStart.row === rowIndex) {
                        const left = Math.min(dragStart.cell, cellIndex);
                        const right = Math.max(dragStart.cell, cellIndex);
                        grid.querySelectorAll(`[data-seat-row="${rowIndex}"]`).forEach((item) => {
                            const index = parseInt(item.dataset.seatCell, 10);
                            if (index >= left && index <= right) {
                                item.classList.add('selecting');
                            }
                        });
                    } else {
                        button.classList.add('selecting');
                    }
                });
                grid.appendChild(button);
            }

            const addRowCell = document.createElement('button');
            addRowCell.type = 'button';
            addRowCell.className = 'row-tool';
            addRowCell.textContent = '+';
            addRowCell.addEventListener('click', () => {
                seatLayout[rowIndex] = rowSeats.map(() => ({ loai_ghe: 'thuong' }));
                renderSeatMap();
            });
            grid.appendChild(addRowCell);
        });

        grid.appendChild(document.createElement('span'));
        grid.appendChild(document.createElement('span'));
        for (let col = 0; col < maxCols; col++) {
            const removeColumn = document.createElement('button');
            removeColumn.type = 'button';
            removeColumn.className = 'row-tool';
            removeColumn.textContent = '-';
            removeColumn.addEventListener('click', () => {
                seatLayout.forEach((row, rowIndex) => setSingleSeat(rowIndex, col, 'trong'));
                normalizeLayout();
                renderSeatMap();
            });
            grid.appendChild(removeColumn);
        }
        grid.appendChild(document.createElement('span'));
        seatMap.appendChild(grid);
    };

    const resetRoomForm = () => {
        editingIndex = null;
        roomNameInput.value = `Phòng ${rooms.length + 1}`;
        roomRowsInput.value = 4;
        roomColsInput.value = 5;
        seatLayout = defaultLayout(4, 5);
        saveRoomButton.textContent = 'Thêm phòng';
        openRoomConfigButton.textContent = '+ Thêm phòng';
        renderSeatMap();
    };

    const openRoomForm = (index = null) => {
        roomConfig.classList.add('open');

        if (index === null) {
            resetRoomForm();
            return;
        }

        const room = rooms[index];
        editingIndex = index;
        roomNameInput.value = room.ten_phong || '';
        seatLayout = cloneLayout(room.so_do_ghe || defaultLayout(room.so_hang || 4, room.so_ghe_moi_hang || 5));
        roomRowsInput.value = seatLayout.length || 1;
        roomColsInput.value = Math.max(...seatLayout.map((row) => row.length), 1);
        saveRoomButton.textContent = 'Cập nhật phòng';
        openRoomConfigButton.textContent = '+ Thêm mới';
        renderSeatMap();
    };

    const closeRoomForm = () => {
        roomConfig.classList.remove('open');
        editingIndex = null;
        openRoomConfigButton.textContent = '+ Thêm phòng';
    };

    const renderRooms = () => {
        roomList.innerHTML = '';
        roomEmpty.style.display = rooms.length ? 'none' : 'block';

        rooms.forEach((room, index) => {
            const tr = document.createElement('tr');
            const layout = cloneLayout(room.so_do_ghe || defaultLayout(room.so_hang || 0, room.so_ghe_moi_hang || 0));
            const seatCount = visualSeatCount(layout);
            const coupleCount = layout.flat().filter((seat) => seat.loai_ghe === 'doi').length;
            tr.innerHTML = `
                <td>${room.id || 'Moi'}</td>
                <td>
                    <strong>${escapeHtml(room.ten_phong)}</strong>
                    <div class="room-summary">${seatCount} cho - ${coupleCount} ghe doi</div>
                </td>
                <td>
                    <span class="row-actions">
                        <button class="action-btn edit-btn" type="button" data-edit-room="${index}">Sửa</button>
                        <button class="action-btn delete-btn" type="button" data-delete-room="${index}">Xóa</button>
                    </span>
                </td>
            `;
            roomList.appendChild(tr);
        });

        document.querySelectorAll('[data-edit-room]').forEach((button) => {
            button.addEventListener('click', () => openRoomForm(parseInt(button.dataset.editRoom, 10)));
        });

        document.querySelectorAll('[data-delete-room]').forEach((button) => {
            button.addEventListener('click', () => {
                openDeleteRoomModal(parseInt(button.dataset.deleteRoom, 10));
            });
        });

        syncRoomsInput();
    };

    openRoomConfigButton.addEventListener('click', () => openRoomForm(null));
    cancelRoomButton.addEventListener('click', closeRoomForm);
    generateSeatMapButton.addEventListener('click', () => {
        const rows = Math.max(1, Math.min(26, parseInt(roomRowsInput.value || '1', 10)));
        const cols = Math.max(1, Math.min(50, parseInt(roomColsInput.value || '1', 10)));
        resizeLayout(rows, cols);
        renderSeatMap();
    });
    document.addEventListener('mouseup', () => {
        if (! dragStart) {
            return;
        }

        if (mouseMoved && dragEnd && (dragEnd.row !== dragStart.row || dragEnd.cell !== dragStart.cell)) {
            makeCoupleSeat(dragStart, dragEnd);
        } else {
            toggleSeat(dragStart.row, dragStart.cell);
        }

        dragStart = null;
        dragEnd = null;
        mouseMoved = false;
        clearSelecting();
    }, { signal: window.CineVietAdmin.pageSignal });

    const saveCurrentRoom = () => {
        const tenPhong = roomNameInput.value.trim();
        const layout = cloneLayout(seatLayout).filter((row) => row.length);

        if (! tenPhong) {
            roomNameInput.focus();
            return false;
        }

        if (! layout.length) {
            alert('Vui lòng tạo ít nhất 1 hàng ghế.');
            return false;
        }

        if (visualSeatCount(layout) === 0) {
            alert('Vui lòng chọn ít nhất 1 vị trí ghế trong sơ đồ.');
            return false;
        }

        const data = {
            id: editingIndex === null ? null : rooms[editingIndex].id,
            ten_phong: tenPhong,
            so_do_ghe: layout,
        };

        if (editingIndex === null) {
            rooms.push(data);
        } else {
            rooms[editingIndex] = data;
        }

        renderRooms();
        closeRoomForm();
        return true;
    };

    saveRoomButton.addEventListener('click', saveCurrentRoom);

    document.getElementById('branch-form').addEventListener('submit', (event) => {
        if (roomConfig.classList.contains('open') && ! saveCurrentRoom()) {
            event.preventDefault();
            return;
        }

        if (! rooms.length) {
            event.preventDefault();
            openRoomForm(null);
            alert('Vui lòng thêm ít nhất 1 phòng chiếu.');
        }
    });

    renderRooms();
</script>
@endpush
