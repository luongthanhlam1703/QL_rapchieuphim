@extends('layouts.user')

@section('body_class', 'flow-page seat-page')

@section('tieu_de', 'Chọn ghế')

@push('styles')
    <style>
        .booking-layout { display: grid; grid-template-columns: minmax(0, 1.3fr) 320px; gap: 18px; align-items: start; }
        .screen { background: #19110f; color: white; text-align: center; padding: 10px; border-radius: 999px; margin: 6px auto 18px; max-width: 420px; letter-spacing: 3px; font-size: 12px; }
        .seat-map-wrap { max-width: 100%; margin: 20px auto; overflow-x: auto; padding: 4px 4px 14px; }
        .so_do_ghe { display: grid; gap: 8px; width: max-content; min-width: 100%; justify-content: center; }
        .seat-row { display: grid; grid-template-columns: 28px repeat(var(--seat-columns), 48px); gap: 8px; align-items: center; }
        .seat-row-label { color: #64748b; text-align: center; font-weight: 800; }
        .seat-space { width: 48px; height: 48px; }
        .ghe { width: 48px; height: 48px; display: flex; align-items: center; justify-content: center; border: 1px solid #999; cursor: pointer; font-size: 13px; border-radius: 6px; font-weight:700; }
        .ghe.thuong { background: #e8f0fe; }
        .ghe.vip { background: #fff3cd; }
        .ghe.doi { width: auto; grid-column: span 2; background: #fce7f3; }
        .ghe.da_dat { background: #d1d5db; color: #6b7280; cursor: not-allowed; }
        .ghe.dang_chon { background: #16a34a; color: white; border-color:#15803d; }
        .chu_thich { display: flex; gap: 14px; flex-wrap: wrap; align-items: center; }
        .chu_thich span { width: 22px; height: 22px; display: inline-flex; margin-right: 4px; vertical-align: middle; }
        .chu_thich .ghe.doi { width: 44px; grid-column: auto; }
        @media (max-width: 900px) {
            .booking-layout { grid-template-columns: 1fr; }
            .seat-map-wrap { margin-inline: -8px; }
        }
    </style>
@endpush

@section('noi_dung')
    @include('partials.booking-progress', ['step' => 1])
    <div class="actions">
        <a class="btn" href="{{ url('/phim/' . $suatChieu->phim->id) }}">&larr; Quay lại phim</a>
        @auth
            <a class="btn" href="{{ url('/ve-cua-toi') }}">Vé của tôi</a>
        @else
            <a class="btn" href="{{ route('login') }}">Đăng nhập để xem vé</a>
        @endauth
    </div>

    <section class="panel booking-film-heading">
        <span class="page-eyebrow">ĐẶT VÉ TẠI CINEVIET</span>
        <h2>Chọn ghế - {{ $suatChieu->phim->ten_phim }}</h2>
        <p>
            Suất: {{ \Carbon\Carbon::parse($suatChieu->ngay_chieu)->format('d/m/Y') }}
            - {{ \Carbon\Carbon::parse($suatChieu->gio_bat_dau)->format('H:i') }}
            · {{ $suatChieu->phongChieu->chiNhanh->ten_chi_nhanh }} · Phòng {{ $suatChieu->phongChieu->ten_phong }}
        </p>
        <p>Giá ghế thường: {{ number_format($suatChieu->gia_ve_goc, 0, ',', '.') }} VND - Ghế đôi: {{ number_format($suatChieu->gia_ve_doi ?: ($suatChieu->gia_ve_goc * 2), 0, ',', '.') }} VND</p>
    </section>

    @if ($soChoTrong === 0)
        <div class="panel">
            <p>Suất chiếu hiện đã hết chỗ. Vui lòng chọn suất chiếu khác.</p>
            <a class="btn btn-primary" href="{{ url('/phim/' . $suatChieu->phim_id) }}">Chọn suất chiếu khác</a>
        </div>
    @else
    <form id="seat-booking-form" method="POST" action="{{ url('/dat-ve/' . $suatChieu->id . '/xac-nhan') }}">
        @csrf
        <div class="party-seat-status">
            <div class="party-size-control">
                <label for="party-size">Số người / số chỗ</label>
                <select id="party-size" name="so_nguoi" required aria-describedby="seat-count-message">
                    <option value="">Chọn số lượng</option>
                    @for ($count = 1; $count <= $soChoTrong; $count++)
                        <option value="{{ $count }}" @selected((string) old('so_nguoi', $soNguoi) === (string) $count)>{{ $count }} người</option>
                    @endfor
                </select>
            </div>
            <span id="selected-seat-count" role="status" aria-live="polite">Chưa chọn số lượng</span>
        </div>
        <p id="seat-count-message" class="muted" role="status" aria-live="polite">Chọn số lượng ở trên, sau đó chọn đủ chỗ ngồi. Ghế đôi tương ứng 2 người.</p>
        <div class="booking-layout">
            <section class="panel">
                <h3>Sơ đồ ghế</h3>
                <div class="screen">MÀN HÌNH</div>

                @php
                    $soDoGhe = $suatChieu->phongChieu->so_do_ghe;
                    $gheTheoKyHieu = $danhSachGhe->keyBy(fn ($ghe) => explode('-', $ghe->ky_hieu_ghe)[0]);
                    $soDoTuDong = ! is_array($soDoGhe) || $soDoGhe === [];

                    if ($soDoTuDong) {
                        $maxHang = 0;
                        $maxCot = 0;
                        $gheTheoToaDo = [];

                        foreach ($danhSachGhe as $gheCu) {
                            preg_match('/^([A-Z])([0-9]+)/', $gheCu->ky_hieu_ghe, $batDau);
                            preg_match('/-([A-Z])([0-9]+)$/', $gheCu->ky_hieu_ghe, $ketThuc);

                            if (! $batDau) {
                                continue;
                            }

                            $hangIndex = ord($batDau[1]) - 65;
                            $cotBatDau = (int) $batDau[2];
                            $cotKetThuc = $ketThuc ? (int) $ketThuc[2] : $cotBatDau;
                            $maxHang = max($maxHang, $hangIndex + 1);
                            $maxCot = max($maxCot, $cotKetThuc);
                            $gheTheoToaDo[$hangIndex][$cotBatDau] = $gheCu->loai_ghe === 'doi' ? 'doi' : $gheCu->loai_ghe;
                        }

                        $soDoGhe = [];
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

                            $soDoGhe[] = $dong;
                        }
                    }

                    $soCot = max(1, collect($soDoGhe)->map(fn ($hang) => count($hang))->max() ?? 1);
                @endphp

                <div class="seat-map-wrap">
                    <div class="so_do_ghe" style="--seat-columns: {{ $soCot }}">
                        @foreach ($soDoGhe as $hangIndex => $hangGhe)
                            @php $soGhe = 1; @endphp
                            <div class="seat-row">
                                <span class="seat-row-label">{{ chr(65 + $hangIndex) }}</span>
                                @foreach ($hangGhe as $cotIndex => $viTri)
                                    @php
                                        $loaiGhe = $viTri['loai_ghe'] ?? 'trong';
                                        $kyHieu = chr(65 + $hangIndex) . ($soDoTuDong ? $cotIndex + 1 : $soGhe);
                                        $ghe = ! in_array($loaiGhe, ['trong', 'bi_an'], true) ? $gheTheoKyHieu->get($kyHieu) : null;
                                    @endphp

                                    @if ($loaiGhe === 'bi_an')
                                        @continue
                                    @elseif ($loaiGhe === 'trong' || ! $ghe)
                                        <span class="seat-space" aria-hidden="true"></span>
                                    @else
                                        @php
                                            $daDat = in_array($ghe->id, $gheDaDat);
                                            $giaGhe = ($ghe->loai_ghe === 'doi'
                                                ? (int) ($suatChieu->gia_ve_doi ?: ((int) $suatChieu->gia_ve_goc * 2))
                                                : (int) $suatChieu->gia_ve_goc) + (int) $ghe->gia_them;
                                            $soGhe++;
                                        @endphp
                                        <label class="ghe {{ $ghe->loai_ghe }} {{ $daDat ? 'da_dat' : '' }}" title="{{ $ghe->loai_ghe }} - {{ number_format($giaGhe, 0, ',', '.') }} VND">
                                            <input type="checkbox" name="ghe_ids[]" value="{{ $ghe->id }}"
                                                   class="seat-checkbox" data-capacity="{{ $ghe->loai_ghe === 'doi' ? 2 : 1 }}" data-price="{{ $giaGhe }}" data-seat="{{ $ghe->ky_hieu_ghe }}" aria-label="Ghế {{ $ghe->ky_hieu_ghe }}"
                                                   @checked(in_array($ghe->id, old('ghe_ids', [])))
                                                   {{ $daDat ? 'disabled' : '' }}
                                                   >
                                            {{ $ghe->ky_hieu_ghe }}
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <p class="chu_thich">
                    <span class="ghe thuong"></span> Ghế thường
                    <span class="ghe vip"></span> Ghế VIP
                    <span class="ghe doi"></span> Ghế đôi
                    <span class="ghe da_dat"></span> Đã đặt
                    <span class="ghe dang_chon"></span> Đang chọn
                </p>
            </section>

            <section class="panel booking-summary">
                <h3>Combo bắp nước</h3>
                @if ($comboDichVus->isEmpty())
                    <p>Hiện chưa có combo đang bán.</p>
                @else
                    <table>
                        <tr>
                            <th>Combo</th>
                            <th>Số lượng</th>
                        </tr>
                        @foreach ($comboDichVus as $combo)
                            <tr>
                                <td>
                                    <strong>{{ $combo->ten_combo }}</strong><br>
                                    <span class="muted">{{ number_format($combo->gia, 0, ',', '.') }} VND</span>
                                </td>
                                <td>
                                    <input type="number" name="combo_so_luong[{{ $combo->id }}]" value="{{ old('combo_so_luong.' . $combo->id, 0) }}" min="0" max="20" data-combo-price="{{ $combo->gia }}" aria-label="Số lượng {{ $combo->ten_combo }}" style="width:70px">
                                </td>
                            </tr>
                        @endforeach
                    </table>
                    <p class="muted">Nhận combo tại quầy dịch vụ bằng mã vé của bạn.</p>
                @endif

                <div class="seat-order-summary" aria-live="polite">
                    <div><span>Ghế đã chọn</span><strong id="selected-seat-names">Chưa chọn ghế</strong></div>
                    <div><span>Tạm tính</span><strong id="booking-estimate">0 đ</strong></div>
                    <p class="muted">Ưu đãi sẽ được tính ở bước thanh toán. Ghế được giữ sau khi bạn tiếp tục.</p>
                </div>
                <div class="actions">
                    <button id="booking-continue" class="btn btn-primary" type="submit" disabled>Tiếp tục thanh toán →</button>
                </div>
            </section>
        </div>
    </form>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/seat-selection.js') }}?v={{ filemtime(public_path('js/seat-selection.js')) }}" defer></script>
@endpush
