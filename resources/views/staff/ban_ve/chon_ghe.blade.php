@extends('layouts.staff')

@section('tieu_de', 'Chọn ghế tại quầy')

@section('noi_dung')
    <style>
        .counter-price { display: flex; gap: 20px; flex-wrap: wrap; margin: 14px 0 0; color: #334155; }
        .counter-total { display: grid; gap: 6px; max-width: 460px; margin-top: 16px; padding-top: 12px; border-top: 1px solid #e2e8f0; }
        .counter-total div { display: flex; justify-content: space-between; gap: 16px; }
        .counter-total .final { font-weight: 800; font-size: 17px; }
        .voucher-field { position: relative; width: min(100%, 360px); margin-top: 8px; }
        .voucher-field input { width: 100%; }
        .voucher-list { position: absolute; z-index: 10; top: calc(100% + 4px); left: 0; right: 0; max-height: 280px; overflow-y: auto; padding: 4px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; box-shadow: 0 12px 26px rgba(15, 23, 42, .15); }
        .voucher-list[hidden] { display: none; }
        .voucher-list button { display: grid; width: 100%; padding: 8px 10px; text-align: left; border: 0; background: #fff; cursor: pointer; }
        .voucher-list button:hover, .voucher-list button:focus-visible { background: #eff6ff; }
        .voucher-list strong { color: #166534; }
        .voucher-list small { color: #64748b; }
        .voucher-empty, .customer-hint { padding: 10px 0 0; color: #64748b; font-size: 13px; }
        .customer-hint.good { color: #166534; }
        .customer-hint.warn { color: #92400e; }
    </style>

    <div class="panel booking-overview">
        <span class="badge">SUẤT CHIẾU ĐANG CHỌN</span>
        <h2>{{ $suatChieu->phim->ten_phim }}</h2>
        <p class="muted">
            {{ $suatChieu->phongChieu->chiNhanh->ten_chi_nhanh }} -
            {{ $suatChieu->phongChieu->ten_phong }} -
            {{ \Carbon\Carbon::parse($suatChieu->ngay_chieu)->format('d/m/Y') }}
            {{ \Carbon\Carbon::parse($suatChieu->gio_bat_dau)->format('H:i') }}
        </p>
        <div class="counter-price">
            <span>Ghế thường: <strong>{{ number_format($suatChieu->gia_ve_goc, 0, ',', '.') }} đ</strong></span>
            <span>Ghế đôi: <strong>{{ number_format($suatChieu->gia_ve_doi ?: ($suatChieu->gia_ve_goc * 2), 0, ',', '.') }} đ</strong></span>
        </div>
    </div>

    <form class="booking-workspace" method="POST" action="{{ route('staff.banve.luu', $suatChieu) }}">
        @csrf
        <div class="booking-main">
        <div class="panel booking-seats">
            <div class="booking-section-heading"><h3><span class="booking-step">01</span> Chọn ghế</h3><span class="muted">Bấm vào ghế để chọn hoặc bỏ chọn</span></div>
            <div class="actions">
                <label>Số ghế thường <input id="adjacent-seat-count" type="number" min="2" max="8" value="2"></label>
                <button id="suggest-adjacent-seats" type="button">Chọn nhóm ghế liền nhau</button>
                <span id="adjacent-seat-result" role="status"></span>
            </div>
            @include('staff.so_do_ghe', [
                'phongChieu' => $suatChieu->phongChieu,
                'gheBiKhoa' => $gheDaDat,
                'choChonGhe' => true,
                'suatChieu' => $suatChieu,
            ])
        </div>

        <div class="panel booking-combos">
            <h3>Combo bắp nước</h3>
            <table>
                <thead><tr><th>Combo</th><th>Giá</th><th>Số lượng</th></tr></thead>
                <tbody>
                    @forelse ($comboDichVus as $combo)
                        <tr>
                            <td>{{ $combo->ten_combo }}</td>
                            <td>{{ number_format($combo->gia, 0, ',', '.') }} VND</td>
                            <td><input type="number" min="0" max="20" value="{{ old('combo_so_luong.' . $combo->id, 0) }}" name="combo_so_luong[{{ $combo->id }}]" data-combo-price="{{ $combo->gia }}"></td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Chưa có combo đang bán.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        </div>
        <aside class="booking-sidebar" aria-label="Thông tin và tổng kết đơn hàng">
        <div class="panel booking-customer">
            <h3><span class="booking-step">02</span> Thông tin khách hàng</h3>
            <label for="ten_khach_hang"><strong>Tên khách / tên gọi nhận đồ</strong></label>
            <input id="ten_khach_hang" type="text" name="ten_khach_hang" maxlength="100" value="{{ old('ten_khach_hang') }}" placeholder="Ví dụ: Minh — không bắt buộc" style="width:100%;margin:8px 0 16px" autocomplete="name">
            <label for="so_dien_thoai_khach"><strong>Số điện thoại tích điểm</strong></label>
            <input id="so_dien_thoai_khach" type="text" name="so_dien_thoai_khach" value="{{ old('so_dien_thoai_khach') }}" placeholder="Khách không có tài khoản thì bỏ trống" style="width:100%;max-width:360px;margin-top:8px" autocomplete="off">
            <div id="customer-info" class="customer-hint" aria-live="polite"></div>

            <label for="ma_giam_gia" style="display:block;margin-top:16px"><strong>Mã giảm giá</strong></label>
            <div class="voucher-field" id="voucher-field">
                <input id="ma_giam_gia" type="text" name="ma_giam_gia" value="{{ old('ma_giam_gia') }}"
                       placeholder="Chọn hoặc nhập mã giảm giá" autocomplete="off" style="text-transform:uppercase"
                       role="combobox" aria-expanded="false" aria-controls="voucher-list" aria-autocomplete="list">
                <div class="voucher-list" id="voucher-list" role="listbox" hidden></div>
            </div>
            <p class="muted booking-customer-note">Nhập số điện thoại để tra cứu tài khoản và ưu đãi hạng. Bỏ trống nếu khách mua trực tiếp.</p>
        </div>

        <div class="panel booking-summary">
            <h3><span class="booking-step">03</span> Tạm tính</h3>
            <div class="counter-total" aria-live="polite">
                <div><span>Vé đã chọn</span><strong id="seat-count">0 ghế</strong></div>
                <div><span>Chi tiết</span><span id="seat-details">Chưa chọn ghế</span></div>
                <div><span>Tiền vé</span><strong id="seat-total">0 đ</strong></div>
                <div><span>Combo</span><strong id="combo-total">0 đ</strong></div>
                <div><span>Giảm ưu đãi hạng</span><strong id="member-discount">0 đ</strong></div>
                <div><span>Giảm mã</span><strong id="voucher-discount">0 đ</strong></div>
                <div class="final"><span>Tổng thanh toán</span><strong id="estimated-total">0 đ</strong></div>
            </div>
        <div class="actions booking-submit">
            <button class="btn-primary" type="submit">Tạo đơn cho thu ngân</button>
            @unless (request()->boolean('modal'))
                <a href="{{ route('staff.banve.index') }}">Quay lại</a>
            @endunless
        </div>
        <p class="booking-checkout-note muted">Đơn được chuyển đến thu ngân để thanh toán.</p>
        </div>
        </aside>
    </form>
    @if (request()->boolean('modal'))
        <script src="{{ asset('js/seller-booking-form.js') }}?v={{ filemtime(public_path('js/seller-booking-form.js')) }}"></script>
    @endif

    <script>
        (() => {
            const vouchers = @json($maGiamGias);
            const lookupUrl = @json(route('staff.banve.tracuukhach'));
            const seatInputs = [...document.querySelectorAll('input[name="ghe_ids[]"]')];
            const comboInputs = [...document.querySelectorAll('[data-combo-price]')];
            const phoneInput = document.getElementById('so_dien_thoai_khach');
            const customerInfo = document.getElementById('customer-info');
            const codeInput = document.getElementById('ma_giam_gia');
            const list = document.getElementById('voucher-list');
            const field = document.getElementById('voucher-field');
            const format = (amount) => new Intl.NumberFormat('vi-VN').format(Math.max(0, amount)) + ' đ';
            let total = 0;
            let customer = null;
            let lookupTimer = null;

            const memberSaving = () => {
                if (!customer?.tim_thay || !customer.du_dieu_kien || total <= 0) return 0;
                let amount = Math.floor(total * Number(customer.phan_tram || 0) / 100);
                if (customer.toi_da !== null && customer.toi_da !== undefined) amount = Math.min(amount, Number(customer.toi_da));
                return Math.min(total, amount);
            };

            const voucherSaving = (voucher) => {
                const eligible = voucher.doi_tuong === 'tat_ca'
                    || (voucher.doi_tuong === 'khach_tai_quay' && !customer?.tim_thay)
                    || (voucher.doi_tuong === 'co_tai_khoan' && customer?.tim_thay)
                    || (voucher.doi_tuong === 'hang_thanh_vien' && customer?.tim_thay && voucher.hang_khach_hang_id !== null && Number(voucher.hang_khach_hang_id) === Number(customer.hang_khach_hang_id));
                if (!eligible) return 0;
                if (total <= 0 || total < Number(voucher.don_hang_toi_thieu)) return 0;
                let amount = voucher.loai_giam === 'phan_tram'
                    ? Math.floor(total * Number(voucher.gia_tri_giam) / 100)
                    : Number(voucher.gia_tri_giam);
                if (voucher.loai_giam === 'phan_tram' && voucher.giam_toi_da !== null) amount = Math.min(amount, Number(voucher.giam_toi_da));
                return Math.min(total, amount);
            };

            const available = () => vouchers
                .map((voucher) => ({ ...voucher, amount: voucherSaving(voucher) }))
                .filter((voucher) => voucher.amount > 0)
                .sort((a, b) => b.amount - a.amount || a.ma_giam_gia.localeCompare(b.ma_giam_gia));

            const renderCustomer = () => {
                customerInfo.className = 'customer-hint';
                if (!phoneInput.value.trim()) {
                    customerInfo.textContent = 'Đối tượng: khách trực tiếp tại quầy, chưa xác định tài khoản.';
                    return;
                }
                if (!customer) {
                    customerInfo.textContent = 'Đang tra cứu khách hàng...';
                    return;
                }
                if (!customer.tim_thay) {
                    customerInfo.classList.add('warn');
                    customerInfo.textContent = 'Đối tượng: khách trực tiếp tại quầy, chưa tìm thấy tài khoản.';
                    return;
                }
                customerInfo.classList.add(customer.du_dieu_kien ? 'good' : 'warn');
                const cap = customer.toi_da ? `, tối đa ${format(Number(customer.toi_da))}` : '';
                const discountText = customer.du_dieu_kien
                    ? `Ưu đãi đầu tháng: giảm ${customer.phan_tram}%${cap}`
                    : (Number(customer.phan_tram || 0) > 0 ? 'Đã dùng ưu đãi tháng này' : 'Hạng hiện tại chưa có ưu đãi đầu tháng');
                customerInfo.textContent = `Khách có tài khoản: ${customer.ten} · ${customer.ten_hang || 'Chưa xếp hạng'} · ${discountText}`;
            };

            const lookupCustomer = () => {
                clearTimeout(lookupTimer);
                const phone = phoneInput.value.trim();
                customer = null;
                if (phone.length < 8) {
                    renderCustomer();
                    update();
                    return;
                }
                renderCustomer();
                lookupTimer = setTimeout(async () => {
                    try {
                        const response = await fetch(`${lookupUrl}?sdt=${encodeURIComponent(phone)}`, { headers: { Accept: 'application/json' } });
                        const result = response.ok ? await response.json() : { tim_thay: false };
                        if (phoneInput.value.trim() !== phone) return;
                        customer = result;
                    } catch (error) {
                        if (phoneInput.value.trim() !== phone) return;
                        customer = { tim_thay: false };
                    }
                    renderCustomer();
                    update();
                }, 400);
            };

            const renderList = () => {
                const typed = codeInput.value.trim().toUpperCase();
                const options = available().filter((voucher) => voucher.ma_giam_gia.includes(typed) || voucher.ten_chuong_trinh.toUpperCase().includes(typed));
                list.replaceChildren();
                if (!options.length) {
                    const empty = document.createElement('div');
                    empty.className = 'voucher-empty';
                    empty.textContent = total ? 'Không có mã phù hợp với đơn hiện tại.' : 'Chọn ghế để xem mã phù hợp.';
                    list.append(empty);
                }
                for (const voucher of options) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.setAttribute('role', 'option');
                    const title = document.createElement('strong');
                    title.textContent = `${voucher.ma_giam_gia} - Giảm ${format(voucher.amount)}`;
                    const detail = document.createElement('small');
                    detail.textContent = voucher.ten_chuong_trinh;
                    button.append(title, detail);
                    button.addEventListener('click', () => {
                        codeInput.value = voucher.ma_giam_gia;
                        list.hidden = true;
                        codeInput.setAttribute('aria-expanded', 'false');
                        update();
                    });
                    list.append(button);
                }
            };

            const update = () => {
                // A pending customer lookup can finish after the receipt replaces the form.
                if (!document.getElementById('seat-count')) return;
                const selected = seatInputs.filter((input) => input.checked);
                const seatTotal = selected.reduce((sum, input) => sum + Number(input.dataset.price || 0), 0);
                const comboTotal = comboInputs.reduce((sum, input) => sum + Number(input.dataset.comboPrice) * Math.max(0, Number(input.value) || 0), 0);
                total = seatTotal + comboTotal;
                const chosen = vouchers.find((voucher) => voucher.ma_giam_gia === codeInput.value.trim().toUpperCase());
                const memberDiscount = memberSaving();
                const voucherDiscount = chosen ? voucherSaving(chosen) : 0;
                const totalDiscount = Math.min(total, memberDiscount + voucherDiscount);

                document.getElementById('seat-count').textContent = `${selected.length} ghế`;
                document.getElementById('seat-details').textContent = selected.length
                    ? selected.map((input) => `${input.dataset.seat} (${input.dataset.seatType}): ${format(Number(input.dataset.price || 0))}`).join(', ')
                    : 'Chưa chọn ghế';
                document.getElementById('seat-total').textContent = format(seatTotal);
                document.getElementById('combo-total').textContent = format(comboTotal);
                document.getElementById('member-discount').textContent = '-' + format(memberDiscount);
                document.getElementById('voucher-discount').textContent = '-' + format(voucherDiscount);
                document.getElementById('estimated-total').textContent = format(total - totalDiscount);
                if (!list.hidden) renderList();
            };

            for (const input of [...seatInputs, ...comboInputs]) input.addEventListener('change', update);
            document.getElementById('suggest-adjacent-seats').addEventListener('click', () => {
                const count = Number(document.getElementById('adjacent-seat-count').value);
                const result = document.getElementById('adjacent-seat-result');
                if (!Number.isInteger(count) || count < 2 || count > 8) {
                    result.textContent = 'Nhập số ghế từ 2 đến 8.';
                    return;
                }
                const rows = [...document.querySelectorAll('.staff-seat-row')];
                let best = null;
                for (const row of rows) {
                    const cells = [...row.children].slice(1);
                    for (let start = 0; start + count <= cells.length; start++) {
                        const seats = cells.slice(start, start + count).map(cell => cell.querySelector('input[name="ghe_ids[]"]'));
                        if (!seats.every(input => input && !input.disabled && input.dataset.seatType === 'Ghế thường')) continue;
                        const score = Math.abs(start + count / 2 - cells.length / 2);
                        if (!best || score < best.score) best = { seats, score };
                    }
                }
                if (!best) {
                    result.textContent = 'Không còn nhóm ghế thường liền nhau theo số lượng đã chọn.';
                    return;
                }
                for (const input of seatInputs) input.checked = best.seats.includes(input);
                result.textContent = 'Đã chọn ' + best.seats.map(input => input.dataset.seat).join(', ') + '.';
                update();
            });
            for (const input of comboInputs) input.addEventListener('input', update);
            phoneInput.addEventListener('input', lookupCustomer);
            codeInput.addEventListener('focus', () => {
                renderList();
                list.hidden = false;
                codeInput.setAttribute('aria-expanded', 'true');
            });
            codeInput.addEventListener('input', update);
            codeInput.addEventListener('input', renderList);
            codeInput.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    list.hidden = true;
                    codeInput.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('click', (event) => {
                if (!field.contains(event.target)) {
                    list.hidden = true;
                    codeInput.setAttribute('aria-expanded', 'false');
                }
            });
            lookupCustomer();
            update();
        })();
    </script>
@endsection
