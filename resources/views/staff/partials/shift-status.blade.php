@if (auth('staff')->user()->canPhanCa())
    @if (auth('staff')->user()->dangTrongCa())
        <p role="status" class="notice" style="padding:10px;border:1px solid #86efac;background:#f0fdf4;color:#166534;border-radius:6px">Đang trong ca làm việc.</p>
    @else
        <p role="status" class="error" style="padding:10px;border:1px solid #fcd34d;background:#fffbeb;color:#92400e;border-radius:6px">Chưa vào ca làm việc. Hãy mở <a href="{{ route('staff.ca_cua_toi') }}">Ca của tôi</a> và bấm “Bắt đầu ca” khi đến giờ. Bạn vẫn có thể xem thông báo và gửi yêu cầu ngoài ca.</p>
    @endif
@endif
