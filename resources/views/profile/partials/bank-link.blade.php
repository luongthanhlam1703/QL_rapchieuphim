<dialog id="bank-link-dialog" class="bank-link-dialog" aria-labelledby="bank-link-title">
    <div class="crop-head">
        <h3 id="bank-link-title">Liên kết ngân hàng / ví điện tử</h3>
        <button class="crop-close" type="button" data-bank-close aria-label="Đóng">×</button>
    </div>
    <form id="bank-link-form" action="{{ route('profile.bank-link.confirm') }}" method="POST"
          data-otp-url="{{ route('profile.bank-link.otp') }}" data-retry-after="{{ $bankLink?->resendAfter() ?? 0 }}">
        @csrf
        <div class="bank-link-fields">
            <p class="muted">Dùng thông tin tài khoản mẫu. Mã OTP sẽ được gửi đến email tài khoản CineViet.</p>
            <div class="profile-field">
                <label for="bank-name">Ngân hàng / Ví điện tử</label>
                <select id="bank-name" name="bank_name" required autofocus>
                    <option value="">Chọn ngân hàng hoặc ví điện tử</option>
                    @foreach (config('bank-link.providers') as $group => $providers)
                        <optgroup label="{{ $group }}">
                            @foreach ($providers as $provider)
                                <option value="{{ $provider }}" @selected($bankLink?->bank_name === $provider)>{{ $provider }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div class="profile-field">
                <label for="bank-account-holder">Tên chủ tài khoản</label>
                <input id="bank-account-holder" name="account_holder_name" type="text" maxlength="120"
                       autocomplete="off" required>
            </div>
            <div class="profile-field">
                <label for="bank-account-number">Số tài khoản</label>
                <input id="bank-account-number" name="account_number" type="text" inputmode="numeric"
                       pattern="[0-9]{6,20}" maxlength="20" title="Từ 6 đến 20 chữ số" autocomplete="off" required>
            </div>
            <div class="profile-field">
                <label for="bank-otp">Mã OTP</label>
                <div class="bank-link-otp-row">
                    <input id="bank-otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}"
                           maxlength="6" title="6 chữ số" autocomplete="one-time-code" required>
                    <button class="btn" id="bank-otp-send" type="button">Gửi mã</button>
                </div>
            </div>
            <p id="bank-link-feedback" class="bank-link-feedback" role="status" aria-live="polite"></p>
        </div>
        <div class="crop-foot">
            <button class="btn" type="button" data-bank-close>Hủy</button>
            <button class="btn btn-primary" id="bank-link-confirm" type="submit">Xác nhận liên kết</button>
        </div>
    </form>
</dialog>
