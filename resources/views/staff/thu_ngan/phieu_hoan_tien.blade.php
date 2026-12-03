@extends('layouts.seller', ['isCashier' => true])

@section('tieu_de', 'Phiếu hoàn tiền')

@section('noi_dung')
    <div class="workflow seller-workspace cashier-workspace">
        <section class="panel seller-head">
            <div class="seller-list-heading">
                <h2>Phiếu hoàn tiền</h2>
                <a href="{{ route('staff.thungan.index') }}">Quay lại danh sách đơn</a>
            </div>
            <nav class="work-tabs" aria-label="Trạng thái phiếu hoàn tiền">
                <a href="{{ route('staff.thungan.hoantien.index') }}" class="{{ $tab === 'can_hoan' ? 'is-active' : '' }}"
                   @if ($tab === 'can_hoan') aria-current="page" @endif>Cần hoàn ({{ $canHoan }})</a>
                <a href="{{ route('staff.thungan.hoantien.index', ['tab' => 'da_xu_ly']) }}" class="{{ $tab === 'da_xu_ly' ? 'is-active' : '' }}"
                   @if ($tab === 'da_xu_ly') aria-current="page" @endif>Đã xử lý</a>
            </nav>
        </section>
        @forelse ($phieus as $phieu)
            @php
                $ve = $phieu->ve;
                $suat = $ve->suatChieu;
                $gheHoan = $phieu->vesNhom->isNotEmpty() ? $phieu->vesNhom->pluck('ghe.ky_hieu_ghe')->filter()->join(', ') : $ve->ghe?->ky_hieu_ghe;
                $dangXuLyBoiToi = $phieu->trang_thai === 'dang_xu_ly' && (int) $phieu->nhan_vien_xu_ly_id === (int) auth('staff')->id();
                $taiKhoanLienKet = $phieu->nguon_dat === 'online' && $phieu->user_id === $ve->user_id
                    ? $phieu->user?->bankLink
                    : null;
                $soTaiKhoanDaChe = $taiKhoanLienKet?->maskedAccountNumber();
            @endphp
            <article class="panel cashier-order-summary">
                <div class="seller-list-heading">
                    <h3><a href="{{ route('staff.thungan.chitiet', $ve) }}">{{ $phieu->ma_don ?: $ve->ma_ve }}</a> · Vé {{ $ve->ma_ve }}</h3>
                    <span class="badge {{ $phieu->trang_thai === 'da_hoan' ? 'success' : ($phieu->trang_thai === 'tu_choi' ? 'danger' : 'warning') }}">{{ $phieu->tenTrangThai() }}</span>
                </div>
                <table>
                    <tr><th>Phim / suất chiếu</th><td>{{ $suat->phim->ten_phim }} · {{ \Carbon\Carbon::parse($suat->ngay_chieu)->format('d/m/Y') }} lúc {{ substr($suat->gio_bat_dau, 0, 5) }}</td></tr>
                    <tr><th>Ghế hoàn</th><td>{{ $gheHoan ?: '—' }}</td></tr>
                    <tr><th>Khách hàng</th><td>{{ $ve->bill_ten_khach ?: $ve->khach_ten ?: $phieu->user?->name ?: 'Khách vãng lai' }}</td></tr>
                    <tr><th>Số tiền hoàn</th><td><strong>{{ number_format($phieu->so_tien_hoan, 0, ',', '.') }} đ</strong>
                        @if ($phieu->so_tien_khong_hoan) · Không hoàn {{ number_format($phieu->so_tien_khong_hoan, 0, ',', '.') }} đ cho combo đã giao @endif</td></tr>
                    <tr><th>Phương thức</th><td>{{ $phieu->phuong_thuc === 'cong_thanh_toan' ? 'Cổng thanh toán' : 'Tiền mặt tại quầy' }}</td></tr>
                    @if ($phieu->nguon_dat === 'online')
                        <tr>
                            <th>Ngân hàng / Ví đã liên kết</th>
                            <td>
                                @if ($taiKhoanLienKet?->bank_name && $soTaiKhoanDaChe)
                                    <strong>{{ $taiKhoanLienKet->bank_name }}</strong>
                                    <br>Chủ tài khoản: {{ $taiKhoanLienKet->account_holder_name ?: 'Chưa cập nhật' }}
                                    <br>Số tài khoản: {{ $dangXuLyBoiToi ? $taiKhoanLienKet->account_number : $soTaiKhoanDaChe }}
                                @else
                                    <span class="muted">Khách chưa liên kết ngân hàng hoặc ví điện tử.</span>
                                @endif
                            </td>
                        </tr>
                    @endif
                    <tr><th>Người xử lý</th><td>{{ $phieu->nhanVienXuLy?->ho_ten ?: '—' }}</td></tr>
                    @if ($phieu->ly_do)<tr><th>Lý do trả vé</th><td>{{ $phieu->ly_do }}</td></tr>@endif
                    @if ($phieu->anh_minh_chung)<tr><th>Minh chứng</th><td><a href="{{ route('staff.thungan.hoantien.anh', $phieu) }}" download>Tải ảnh đính kèm</a></td></tr>@endif
                    @if ($phieu->ma_giao_dich_hoan)<tr><th>Mã tham chiếu hoàn tiền</th><td>{{ $phieu->ma_giao_dich_hoan }}</td></tr>@endif
                    @if ($phieu->ghi_chu_xu_ly)<tr><th>Lý do từ chối</th><td>{{ $phieu->ghi_chu_xu_ly }}</td></tr>@endif
                </table>
                @if ($phieu->trang_thai === 'cho_xu_ly')
                    <form method="POST" class="actions" action="{{ route('staff.thungan.hoantien.nhan', $phieu) }}">
                        @csrf
                        <button class="btn-primary" type="submit">Nhận xử lý</button>
                    </form>
                @elseif ($dangXuLyBoiToi)
                    @if ($phieu->phuong_thuc === 'cong_thanh_toan')
                        <p class="muted">Sau khi hoàn tiền ngoài CineViet, nhập mã giao dịch hoặc chứng từ đã xác minh.</p>
                    @endif
                    <form method="POST" class="actions seller-filter" action="{{ route('staff.thungan.hoantien.hoantat', $phieu) }}">
                        @csrf
                        @if ($phieu->phuong_thuc === 'tien_mat')
                            <label><input type="checkbox" name="xac_nhan_tien_mat" value="1" required> Đã trả tiền mặt cho khách</label>
                        @else
                            <label>Mã chứng từ hoàn tiền<input name="chung_tu_hoan" maxlength="100" required></label>
                        @endif
                        <button class="btn-primary" type="submit">Xác nhận đã hoàn</button>
                    </form>
                    <form method="POST" class="actions seller-filter" action="{{ route('staff.thungan.hoantien.tuchoi', $phieu) }}">
                        @csrf
                        <label for="ly-do-tu-choi-{{ $phieu->id }}">Lý do từ chối</label>
                        <input id="ly-do-tu-choi-{{ $phieu->id }}" name="ghi_chu_xu_ly" maxlength="500" required>
                        <button type="submit">Từ chối</button>
                    </form>
                @endif
            </article>
        @empty
            <section class="panel seller-empty">{{ $tab === 'can_hoan' ? 'Không có phiếu cần hoàn tiền.' : 'Chưa có phiếu đã xử lý.' }}</section>
        @endforelse
        {{ $phieus->links('admin.partials.pagination') }}
    </div>
@endsection
