@php
    [$mgrStatus, $mgrTone] = match (true) {
        $ca->trang_thai === 'co_phep' => ['Nghỉ phép', 'info'],
        $ca->trang_thai === 'nghi' => ['Nghỉ', 'info'],
        (bool) $ca->ket_thuc_thuc_te => ['Đã kết thúc', 'ok'],
        (bool) $ca->bat_dau_thuc_te && $ca->trongKhungGio() => ['Đang trong ca', 'ok'],
        (bool) $ca->bat_dau_thuc_te => ['Chưa kết thúc ca', 'warn'],
        now()->gte($ca->ketThucDuKien()) => ['Vắng', 'danger'],
        default => ['Chưa bắt đầu', 'warn'],
    };
@endphp
<span class="mgr-badge" data-tone="{{ $mgrTone }}">{{ $mgrStatus }}</span>
