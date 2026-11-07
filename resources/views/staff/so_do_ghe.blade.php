@php
    $soDo = $phongChieu->so_do_ghe;
    $gheTheoKyHieu = $phongChieu->ghes->keyBy('ky_hieu_ghe');
    $gheBiKhoa = $gheBiKhoa ?? [];
    $gheTrongDon = $gheTrongDon ?? [];
    $choChonGhe = $choChonGhe ?? false;

    if (! is_array($soDo) || $soDo === []) {
        $maxHang = 0;
        $maxCot = 0;
        $gheTheoToaDo = [];

        foreach ($phongChieu->ghes as $gheCu) {
            if (! preg_match('/^([A-Z])([0-9]+)/', $gheCu->ky_hieu_ghe, $batDau)) {
                continue;
            }

            preg_match('/-([A-Z])([0-9]+)$/', $gheCu->ky_hieu_ghe, $ketThuc);
            $hangIndex = ord($batDau[1]) - 65;
            $cotBatDau = (int) $batDau[2];
            $cotKetThuc = $ketThuc ? (int) $ketThuc[2] : $cotBatDau;
            $maxHang = max($maxHang, $hangIndex + 1);
            $maxCot = max($maxCot, $cotKetThuc);
            $gheTheoToaDo[$hangIndex][$cotBatDau] = $gheCu->loai_ghe === 'doi' ? 'doi' : 'thuong';
        }

        $soDo = [];
        for ($hang = 0; $hang < $maxHang; $hang++) {
            $dong = [];
            $cot = 1;

            while ($cot <= $maxCot) {
                $loaiGhe = $gheTheoToaDo[$hang][$cot] ?? 'trong';
                $dong[] = ['loai_ghe' => $loaiGhe];
                if ($loaiGhe === 'doi') {
                    $dong[] = ['loai_ghe' => 'bi_an'];
                    $cot += 2;
                } else {
                    $cot++;
                }
            }
            $soDo[] = $dong;
        }
    }

    $soCot = max(1, collect($soDo)->map(fn ($hang) => count($hang))->max() ?? 1);
@endphp

@once
    <style>
        .staff-screen { max-width: 420px; margin: 8px auto 20px; padding: 10px; border-radius: 999px; background: #19110f; color: #fff; text-align: center; font-size: 12px; letter-spacing: 3px; }
        .staff-seat-scroll { max-width: 100%; overflow-x: auto; padding: 4px 4px 12px; }
        .staff-seat-map { display: grid; gap: 8px; width: max-content; min-width: 100%; justify-content: center; }
        .staff-seat-row { display: grid; grid-template-columns: 28px repeat(var(--seat-columns), 48px); align-items: center; gap: 8px; }
        .staff-seat-row-name { color: #64748b; text-align: center; font-weight: 800; }
        .staff-seat-space { width: 48px; height: 48px; }
        .staff-seat { width: 48px; height: 48px; padding: 0; display: flex; align-items: center; justify-content: center; border: 1px solid #b4c0d1; border-radius: 6px; background: #e8f0fe; color: #172033; font-size: 13px; font-weight: 700; }
        label.staff-seat { cursor: pointer; }
        .staff-seat.doi { width: auto; grid-column: span 2; background: #fce7f3; }
        .staff-seat.bi-khoa { background: #d1d5db; color: #6b7280; cursor: not-allowed; }
        .staff-seat.trong-don, .staff-seat:has(input:checked) { background: #16a34a; border-color: #15803d; color: #fff; }
        .staff-seat input { position: absolute; opacity: 0; width: 1px; height: 1px; padding: 0; }
        .staff-seat:focus-within { outline: 2px solid #2563eb; outline-offset: 2px; }
        .staff-seat-legend { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; margin: 16px 0 0; color: #475569; }
        .staff-seat-legend-item { display: inline-flex; align-items: center; gap: 6px; }
        .staff-seat-legend .staff-seat { width: 22px; height: 22px; flex: 0 0 auto; }
        .staff-seat-legend .staff-seat.doi { width: 44px; }
    </style>
@endonce

<div class="staff-screen">MÀN HÌNH</div>
<div class="staff-seat-scroll">
    <div class="staff-seat-map" style="--seat-columns: {{ $soCot }}">
        @foreach ($soDo as $hangIndex => $hangGhe)
            @php $soGhe = 1; @endphp
            <div class="staff-seat-row">
                <span class="staff-seat-row-name">{{ chr(65 + $hangIndex) }}</span>
                @foreach ($hangGhe as $viTri)
                    @php
                        $loaiGhe = $viTri['loai_ghe'] ?? 'trong';
                        $kyHieu = chr(65 + $hangIndex) . $soGhe;
                        $ghe = ! in_array($loaiGhe, ['trong', 'bi_an'], true) ? $gheTheoKyHieu->get($kyHieu) : null;
                    @endphp
                    @if ($loaiGhe === 'bi_an')
                        @continue
                    @elseif ($loaiGhe === 'trong' || ! $ghe)
                        <span class="staff-seat-space" aria-hidden="true"></span>
                    @else
                        @php
                            $soGhe++;
                            $biKhoa = in_array($ghe->id, $gheBiKhoa, true);
                            $trongDon = in_array($ghe->id, $gheTrongDon, true);
                            $tenLoai = $ghe->loai_ghe === 'doi' ? 'Ghế đôi' : 'Ghế thường';
                            $giaGhe = isset($suatChieu)
                                ? (int) ($ghe->loai_ghe === 'doi'
                                    ? ($suatChieu->gia_ve_doi ?: ((int) $suatChieu->gia_ve_goc * 2))
                                    : $suatChieu->gia_ve_goc) + (int) $ghe->gia_them
                                : null;
                        @endphp
                        @if ($choChonGhe)
                            <label class="staff-seat {{ $ghe->loai_ghe }} {{ $biKhoa ? 'bi-khoa' : '' }}" title="{{ $tenLoai }} {{ $ghe->ky_hieu_ghe }}{{ $giaGhe !== null ? ' - ' . number_format($giaGhe, 0, ',', '.') . ' đ' : '' }}{{ $biKhoa ? ' - Đã giữ hoặc đã bán' : '' }}">
                                <input type="checkbox" name="ghe_ids[]" value="{{ $ghe->id }}" data-seat="{{ $ghe->ky_hieu_ghe }}" data-seat-type="{{ $tenLoai }}" @if ($giaGhe !== null) data-price="{{ $giaGhe }}" @endif @disabled($biKhoa) @checked(in_array($ghe->id, old('ghe_ids', [])))>
                                {{ $ghe->ky_hieu_ghe }}
                            </label>
                        @else
                            <span class="staff-seat {{ $ghe->loai_ghe }} {{ $trongDon ? 'trong-don' : ($biKhoa ? 'bi-khoa' : '') }}" title="{{ $tenLoai }} {{ $ghe->ky_hieu_ghe }}">
                                {{ $ghe->ky_hieu_ghe }}
                            </span>
                        @endif
                    @endif
                @endforeach
            </div>
        @endforeach
    </div>
</div>
<div class="staff-seat-legend">
    <span class="staff-seat-legend-item"><span class="staff-seat thuong"></span> Ghế thường</span>
    <span class="staff-seat-legend-item"><span class="staff-seat doi"></span> Ghế đôi</span>
    <span class="staff-seat-legend-item"><span class="staff-seat bi-khoa"></span> Đã giữ hoặc đã bán</span>
    @unless ($choChonGhe)
        <span class="staff-seat-legend-item"><span class="staff-seat trong-don"></span> Ghế trong đơn</span>
    @endunless
</div>
