<dialog id="ticket-return-dialog" class="ticket-return-dialog" aria-labelledby="ticket-return-title"
        @if ($errors->traVe->any()) data-open-on-validation @endif>
    <header>
        <h3 id="ticket-return-title">Yêu cầu trả vé</h3>
        <button class="btn" type="button" data-ticket-return-close aria-label="Đóng">×</button>
    </header>
    <form method="POST" action="{{ route('datve.huyve', $ve) }}" enctype="multipart/form-data">
        @csrf
        @method('DELETE')
        <div class="ticket-return-fields">
            @if ($errors->traVe->any())
                <div role="alert" class="ticket-return-error">
                    @foreach ($errors->traVe->all() as $loi)<p>{{ $loi }}</p>@endforeach
                </div>
            @endif
            <fieldset>
                <legend>Chọn lý do trả vé</legend>
                @foreach (\App\Services\HuyVeService::LY_DO as $ma => $lyDo)
                    <label><input type="checkbox" name="ly_do[]" value="{{ $ma }}" @checked(in_array($ma, (array) old('ly_do', []), true))> {{ $lyDo }}</label>
                @endforeach
            </fieldset>
            <label for="ticket-return-other">Lý do khác
                <textarea id="ticket-return-other" name="ly_do_khac" rows="3" maxlength="300">{{ old('ly_do_khac') }}</textarea>
            </label>
            <label for="ticket-return-image">Ảnh minh chứng <small>(không bắt buộc)</small>
                <input id="ticket-return-image" type="file" name="anh_minh_chung" accept="image/jpeg,image/png,image/webp">
                <small>JPG, PNG hoặc WebP, tối đa 5 MB.</small>
            </label>
            <p>Yêu cầu áp dụng cho toàn bộ ghế còn hiệu lực của vé. Sau khi gửi, bạn có 60 giây để giữ lại vé hoặc xác nhận hủy ngay.</p>
        </div>
        <footer>
            <button class="btn" type="button" data-ticket-return-close>Quay lại</button>
            <button class="btn btn-primary" type="submit">Gửi yêu cầu</button>
        </footer>
    </form>
</dialog>
