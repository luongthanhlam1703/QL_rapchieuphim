@extends('layouts.user')

@section('body_class', 'account-page account-ledger')

@section('tieu_de', 'Lịch sử giao dịch')



@section('noi_dung')
@include('partials.ledger-icons')
    <div class="profile-content ledger-content">
        <div class="history-heading">
            <div><h2>Lịch sử giao dịch</h2><p>Theo dõi các đơn đặt vé và trạng thái thanh toán của bạn.</p></div>
            <dl class="history-stats" aria-label="Thống kê giao dịch">
                <div><dt>Tổng đơn</dt><dd>{{ $thongKeGiaoDich['tong'] }}</dd></div>
                <div><dt>Thành công</dt><dd>{{ $thongKeGiaoDich['thanh_cong'] }}</dd></div>
                <div><dt>Hủy / thất bại</dt><dd>{{ $thongKeGiaoDich['khong_thanh_cong'] }}</dd></div>
            </dl>
        </div>
        <div class="history-toolbar">
            <nav class="ledger-filters" aria-label="Lọc giao dịch theo trạng thái">
                @foreach (['' => 'Tất cả', 'da_thanh_toan' => 'Đã thanh toán', 'cho_thanh_toan' => 'Chờ thanh toán', 'that_bai' => 'Thất bại', 'da_huy' => 'Đã hủy'] as $value => $label)
                    <a class="{{ request('trang_thai', '') === $value ? 'active' : '' }}" href="{{ route('profile.lichsugiaodich', array_filter(['trang_thai' => $value, 'keyword' => request('keyword')], fn ($value) => $value !== null && $value !== '')) }}" @if (request('trang_thai', '') === $value) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <form class="history-search" method="GET" action="{{ route('profile.lichsugiaodich') }}" role="search">
                @if (request('trang_thai'))<input type="hidden" name="trang_thai" value="{{ request('trang_thai') }}">@endif
                <button type="submit" aria-label="Tìm giao dịch"><svg class="ledger-icon" aria-hidden="true"><use href="#ledger-search"/></svg></button>
                <input type="search" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm theo mã GD, tên phim…" aria-label="Tìm theo mã giao dịch hoặc tên phim" maxlength="150">
            </form>
        </div>

        <div class="history-list">
            @forelse ($giaoDichList as $giaoDich)
                @php
                    $status = [
                        'da_thanh_toan' => ['Đã thanh toán', 'paid', '✓'],
                        'thanh_cong' => ['Đã thanh toán', 'paid', '✓'],
                        'cho_thanh_toan' => ['Chờ thanh toán', 'pending', '◷'],
                        'that_bai' => ['Thất bại', 'failed', '!'],
                        'qua_han' => ['Đã hết hạn chờ', 'failed', '◷'],
                        'da_huy' => ['Đã hủy', 'cancelled', '⊘'],
                    ][$giaoDich->trang_thai] ?? ['Chưa xác định', 'pending', '◷'];
                    $daThanhToan = $status[1] === 'paid';
                    $khongThanhCong = in_array($status[1], ['failed', 'cancelled'], true);
                @endphp
                <article class="history-entry is-{{ $status[1] }}">
                    <div class="history-order">
                        <div class="history-order-heading"><h3>{{ $giaoDich->ma_don }}</h3><span class="ledger-status is-{{ $status[1] }}"><span aria-hidden="true">{{ $status[2] }}</span> {{ $status[0] }}</span></div>
                        <p class="history-meta">{{ $giaoDich->so_ve }} vé @if ($giaoDich->ngay_giao_dich) · {{ \Carbon\Carbon::parse($giaoDich->ngay_giao_dich)->format('d/m/Y H:i') }} @endif @if ($giaoDich->cong_thanh_toan) · {{ strtoupper(strtok($giaoDich->cong_thanh_toan, ' /')) }} @endif</p>
                        <p class="history-movie"><svg class="ledger-icon" aria-hidden="true"><use href="#ledger-film"/></svg><span>{{ $giaoDich->ten_phim ?: 'Thông tin phim đang cập nhật' }} @if ($giaoDich->ghe_ngoi) <span class="history-seats">(Ghế {{ $giaoDich->ghe_ngoi }})</span> @endif</span></p>
                    </div>
                    <div class="history-amount {{ $khongThanhCong ? 'is-muted' : '' }}">
                        @if ($khongThanhCong)
                            <del>{{ number_format((int) $giaoDich->tong_tien, 0, ',', '.') }} đ</del>
                            <small>Giá trị đơn {{ $status[1] === 'cancelled' ? 'đã hủy' : 'chưa hoàn tất' }}</small>
                        @else
                            <strong>{{ $daThanhToan ? '- ' : '' }}{{ number_format((int) $giaoDich->tong_tien, 0, ',', '.') }} đ</strong>
                            @if (! $daThanhToan)<small>Chưa thanh toán</small>@endif
                        @endif
                    </div>
                    <div class="history-action">
                        @if ($giaoDich->chi_tiet_url)
                            <a class="btn {{ $daThanhToan ? 'btn-primary' : '' }}" href="{{ $giaoDich->chi_tiet_url }}">@if ($daThanhToan)<svg class="ledger-icon" aria-hidden="true"><use href="#ledger-ticket"/></svg>@endif Xem chi tiết</a>
                        @else
                            <span class="history-unavailable">Không còn chi tiết vé</span>
                        @endif
                    </div>
                </article>
            @empty
                <section class="ledger-empty">
                    <svg class="ledger-icon" aria-hidden="true"><use href="#ledger-ticket"/></svg>
                    <h3>{{ request('trang_thai') || request('keyword') ? 'Không tìm thấy giao dịch phù hợp' : 'Bạn chưa có giao dịch nào.' }}</h3>
                    <p>{{ request('trang_thai') || request('keyword') ? 'Thử đổi từ khóa hoặc xem lại tất cả giao dịch.' : 'Lịch sử các đơn đặt vé sẽ xuất hiện tại đây.' }}</p>
                    <a class="btn" href="{{ route('profile.lichsugiaodich') }}">Xem tất cả giao dịch</a>
                </section>
            @endforelse
        </div>
        {{ $giaoDichList->links('partials.ledger-pagination', ['itemLabel' => 'giao dịch']) }}
    </div>
@endsection
