<nav class="booking-progress" aria-label="Tiến trình đặt vé">
    <a href="{{ route('lichchieu.danh_sach') }}" class="booking-return">← Lịch chiếu</a>
    <ol>
        @foreach (['Số người, ghế & combo', 'Thanh toán', 'Nhận vé QR'] as $label)
            <li class="{{ $loop->iteration === $step ? 'current' : ($loop->iteration < $step ? 'complete' : '') }}" @if ($loop->iteration === $step) aria-current="step" @endif>
                <span>{{ $loop->iteration < $step ? '✓' : $loop->iteration }}</span>{{ $label }}
            </li>
        @endforeach
    </ol>
</nav>
