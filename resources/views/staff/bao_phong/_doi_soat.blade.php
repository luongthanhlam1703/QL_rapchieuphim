<form method="POST" action="{{ route('staff.quanly.baophong.doisoat', $don) }}">
    @csrf
    <input type="hidden" name="lenh_id" value="{{ $lenh->id }}">
    <input type="hidden" name="ma_online" value="{{ $thamChieu }}">
    @if ($chiHoan)
        <input type="hidden" name="ket_qua" value="da_hoan">
    @else
        <label>Kết quả đã xác minh trên VNPAY
            <select name="ket_qua" required>
                <option value="">Chọn kết quả</option>
                @unless ($lenh->ma_giao_dich)<option value="khong_thu">Không thu tiền</option>@endunless
                <option value="da_hoan">Đã hoàn tiền ngoài hệ thống</option>
                @if (app(\App\Services\DatBaoPhongService::class)->duocThu($don))
                    <option value="da_thu">Đã thu tiền, xác nhận khoản thanh toán</option>
                @endif
            </select>
        </label>
        <label>Mã giao dịch VNPAY khi xác nhận thu hoặc hoàn<input name="ma_giao_dich" value="{{ $lenh->ma_giao_dich }}" maxlength="30"></label>
    @endif
    <label>Mã chứng từ đối soát<input name="ma_chung_tu" maxlength="80" required></label>
    <label>Ghi chú xác minh<textarea name="ghi_chu" rows="2" maxlength="2000" required></textarea></label>
    <div class="actions"><button type="submit">{{ $chiHoan ? 'Ghi nhận đã hoàn tiền' : 'Lưu kết quả đối soát' }}</button></div>
</form>
