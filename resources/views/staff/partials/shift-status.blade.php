@php
    $nhanVienCa = auth('staff')->user();
@endphp
@if ($nhanVienCa?->canPhanCa())
    @if ($nhanVienCa->dangTrongCa())
        <p role="status" class="notice" style="padding:10px;border:1px solid #86efac;background:#f0fdf4;color:#166534;border-radius:6px">Đang trong ca làm việc.</p>
    @else
        @php
            $hienTaiCa = now();
            $caSapBatDau = $nhanVienCa->phanCas()->where('chi_nhanh_id', $nhanVienCa->chi_nhanh_id)
                ->where('ngay_lam', $hienTaiCa->toDateString())->where('trang_thai', 'di_lam')
                ->whereNull('bat_dau_thuc_te')->whereNull('ket_thuc_thuc_te')
                ->where('gio_bat_dau', '<=', $hienTaiCa->format('H:i:s'))->where('gio_ket_thuc', '>', $hienTaiCa->format('H:i:s'))
                ->orderBy('gio_bat_dau')->first();
        @endphp
        <p role="status" class="error" style="padding:10px;border:1px solid #fcd34d;background:#fffbeb;color:#92400e;border-radius:6px">Chưa vào ca làm việc. Xem lịch tại <a href="{{ route('staff.ca_cua_toi') }}">Ca của tôi</a>.</p>
        @if ($caSapBatDau)
            <form method="POST" action="{{ route('staff.ca.ghinhan', $caSapBatDau) }}">
                @csrf
                <input type="hidden" name="thao_tac" value="bat_dau">
                <button class="btn-primary" type="submit">Bắt đầu ca</button>
            </form>
        @endif
    @endif
@endif
