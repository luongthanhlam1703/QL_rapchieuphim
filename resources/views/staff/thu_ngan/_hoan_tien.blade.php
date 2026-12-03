@if ($ve->nguon_dat === 'truc_tiep')
<section class="panel cashier-refund-panel" aria-labelledby="refund-title">
    <h3 id="refund-title">Hoàn tiền vé tại quầy</h3>
    <p class="muted">Chọn vé cần hoàn. Hoàn 100% số tiền thực thu của vé, bao gồm combo gắn vé chưa giao và đã trừ giảm giá. Chỉ áp dụng trước giờ chiếu, chưa vào rạp, chưa giao combo. QR đã hoàn không được sử dụng lại.</p>
    <form method="POST" action="{{ route('staff.thungan.hoantien', $ve) }}" class="cashier-refund-form" onsubmit="return confirm('Xác nhận đã trả đủ tiền cho khách và hủy các vé được chọn? Không thể hoàn cùng vé lần nữa.')">
        @csrf
        <table><thead><tr><th>Chọn</th><th>Mã vé / Ghế</th><th>Số tiền hoàn</th><th>Điều kiện</th></tr></thead><tbody>
        @foreach ($veList as $ticket)
            <tr><td><input type="checkbox" name="ve_ids[]" value="{{ $ticket->id }}" data-refund-amount="{{ (int) $ticket->tong_tien }}" aria-label="Hoàn vé {{ $ticket->ma_ve }}" @disabled($lyDoHoan[$ticket->id]) @checked(!$lyDoHoan[$ticket->id] && (old('ve_ids') === null ? $ticket->id === $ve->id : in_array($ticket->id, old('ve_ids', []))))></td>
                <td>{{ $ticket->ma_ve }} · {{ $ticket->ghe?->ky_hieu_ghe }}</td><td>{{ number_format($ticket->tong_tien, 0, ',', '.') }} đ</td>
                <td>{{ $lyDoHoan[$ticket->id] ?: 'Có thể hoàn' }}</td></tr>
        @endforeach
        </tbody></table>
        @if ($lyDoHoan->contains(fn ($reason) => $reason === null))
            <div class="actions"><strong>Tổng hoàn: <span data-refund-total>0</span> đ</strong></div>
            <label for="refund-reason">Lý do hoàn tiền</label>
            <textarea id="refund-reason" name="ly_do" rows="2" minlength="3" maxlength="500" required placeholder="Ví dụ: khách không còn nhu cầu xem">{{ old('ly_do') }}</textarea>
            <label class="cashier-refund-confirm"><input type="checkbox" name="da_tra_tien" value="1" required> Tôi đã trả đủ số tiền trên cho khách bằng tiền mặt.</label>
            <p class="muted">Hệ thống ghi nhận tiền Thu ngân đã trả tại quầy; thao tác này không chuyển tiền qua ngân hàng. Hủy vé chưa thanh toán không phải hoàn tiền.</p>
            <div class="actions"><button type="submit" class="btn-danger">Xác nhận hoàn tiền và hủy vé đã chọn</button></div>
        @endif
    </form>
</section>
@endif
@php($refundedTickets = $veList->filter(fn ($ticket) => $ticket->hoanTien !== null))
@if ($refundedTickets->isNotEmpty())
<section class="panel">
    <h3>Lịch sử hoàn tiền tại quầy</h3>
    @foreach ($refundedTickets->groupBy(fn ($ticket) => $ticket->hoanTien->hoan_tien_tai_quay_id) as $tickets)
        @php($receipt = $tickets->first()->hoanTien->phieu)
        <p><strong>{{ $receipt->ma_phieu }} · {{ number_format($receipt->so_tien, 0, ',', '.') }} đ</strong><br>
            {{ $receipt->created_at->format('d/m/Y H:i:s') }} · {{ $receipt->ten_nhan_vien }} · Tiền mặt<br>
            Vé: {{ $tickets->pluck('ma_ve')->join(', ') }}<br>Lý do: {{ $receipt->ly_do }}</p>
    @endforeach
</section>
@endif
