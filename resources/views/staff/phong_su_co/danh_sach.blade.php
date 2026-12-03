@extends('layouts.staff')

@section('tieu_de', 'Phòng & sự cố')

@section('noi_dung')
    @include('staff.quan_ly._menu')
    @php
        $nhanTrangThai = [
            'moi' => 'Chờ xác nhận',
            'dang_xu_ly' => 'Đang xử lý',
            'da_sua' => 'Chờ mở lại',
            'hoan_tat' => 'Hoàn tất',
            'tu_choi' => 'Từ chối',
        ];
        $nhanMucDo = ['nhe' => 'Nhẹ', 'vua' => 'Vừa', 'nang' => 'Nặng'];
    @endphp

    <div class="panel">
        <span class="mgr-badge" data-tone="info">Phòng & sự cố</span>
        <h2>Điều phối bảo trì phòng</h2>
        <p class="muted">Quản lý xác nhận tạm dừng phòng, từ chối báo nhầm và mở lại phòng sau khi kỹ thuật báo sửa xong.</p>
        <div class="actions">
            @foreach ($tabs as $key => $tabInfo)
                <a class="{{ $tab === $key ? 'btn-primary' : '' }}" href="{{ route('staff.quanly.baotri.danhsach', ['tab' => $key]) }}">
                    {{ $tabInfo['label'] }}
                    @if (($demTheoTab[$key] ?? 0) > 0)
                        <span class="mgr-badge" data-tone="info">{{ $demTheoTab[$key] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    <div class="panel">
        <div class="mgr-table-wrap" tabindex="0"><table class="mgr-table">
            <thead>
                <tr>
                    <th>Phòng/Ghế</th>
                    <th>Sự cố</th>
                    <th>Mức độ</th>
                    <th>Người báo</th>
                    <th>Mốc xử lý</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($baoLois as $baoLoi)
                    <tr>
                        <td>
                            <strong>{{ $baoLoi->phongChieu?->ten_phong }}</strong><br>
                            {{ $baoLoi->ghe ? 'Ghế ' . $baoLoi->ghe->ky_hieu_ghe : 'Toàn phòng' }}<br>
                            <span class="mgr-badge" data-tone="{{ ['moi'=>'danger','dang_xu_ly'=>'warn','da_sua'=>'info','hoan_tat'=>'ok','tu_choi'=>'info'][$baoLoi->trang_thai] }}">{{ $nhanTrangThai[$baoLoi->trang_thai] ?? $baoLoi->trang_thai }}</span>
                        </td>
                        <td>
                            <strong>{{ $baoLoi->tieu_de }}</strong><br>
                            <span class="muted">{{ $baoLoi->mo_ta }}</span>
                            @if ($baoLoi->trang_thai === 'tu_choi' && $baoLoi->ly_do_tu_choi)
                                <br><strong>Lý do từ chối:</strong> {{ $baoLoi->ly_do_tu_choi }}
                            @endif

                            @if ($tab === 'cho_xac_nhan')
                                @php $suats = $suatSapToiTheoBaoTri->get($baoLoi->id, collect()); @endphp
                                <div class="mgr-notice mgr-spaced" data-tone="warn">
                                    Tạm dừng sẽ chặn bán vé mới cho các suất này. Vé đã bán không tự hủy, cần xử lý riêng.
                                </div>
                                <div class="mgr-table-wrap" tabindex="0"><table class="mgr-table">
                                    <tr><th>Phim</th><th>Ngày giờ</th><th class="mgr-number">Vé đã thanh toán</th></tr>
                                    @forelse ($suats as $suat)
                                        <tr>
                                            <td>{{ $suat->phim?->ten_phim }}</td>
                                            <td>{{ \Carbon\Carbon::parse($suat->ngay_chieu)->format('d/m/Y') }} {{ substr($suat->gio_bat_dau, 0, 5) }} - {{ substr($suat->gio_ket_thuc, 0, 5) }}</td>
                                            <td class="mgr-number">{{ $suat->ve_da_thanh_toan }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3">@include('staff.quan_ly._empty', ['message' => 'Không có suất sắp chiếu trong phòng này.'])</td></tr>
                                    @endforelse
                                </table></div>
                            @endif
                        </td>
                        <td><span class="mgr-badge" data-tone="{{ ['nhe'=>'info','vua'=>'warn','nang'=>'danger'][$baoLoi->muc_do] }}">{{ $nhanMucDo[$baoLoi->muc_do] ?? $baoLoi->muc_do }}</span></td>
                        <td>
                            {{ $baoLoi->nhanVienBao?->ho_ten ?: '-' }}<br>
                            {{ $baoLoi->thoi_gian_bao?->format('H:i d/m/Y') ?: '-' }}
                        </td>
                        <td>
                            @if ($baoLoi->quanLyXacNhan)
                                Tạm dừng: {{ $baoLoi->quanLyXacNhan->ho_ten }}<br>
                                {{ $baoLoi->xac_nhan_tam_dung_luc?->format('H:i d/m/Y') }}<br>
                            @endif
                            @if ($baoLoi->nhanVienXuLy)
                                {{ $baoLoi->thoi_gian_hoan_tat ? 'Sửa xong' : 'Đang sửa' }} · {{ $baoLoi->nhanVienXuLy->ho_ten }}<br>
                                {{ $baoLoi->thoi_gian_hoan_tat?->format('H:i d/m/Y') }}<br>
                            @endif
                            @if ($baoLoi->ghi_chu_sua)<span class="muted">{{ $baoLoi->ghi_chu_sua }}</span><br>@endif
                            @if ($baoLoi->quanLyMoLai)
                                Mở lại: {{ $baoLoi->quanLyMoLai->ho_ten }}<br>
                                {{ $baoLoi->mo_lai_luc?->format('H:i d/m/Y') }}
                            @endif
                        </td>
                        <td>
                            @if ($baoLoi->trang_thai === 'moi')
                                <form method="POST" action="{{ route('staff.quanly.baotri.tamdung', $baoLoi) }}" class="mgr-filterbar" onsubmit="return confirm('Xác nhận tạm dừng phòng này?')">
                                    @csrf
                                    <button class="btn-primary" type="submit">Xác nhận tạm dừng</button>
                                </form>
                                <form method="POST" action="{{ route('staff.quanly.baotri.tuchoi', $baoLoi) }}" class="mgr-filterbar" onsubmit="return confirm('Từ chối báo lỗi này?')">
                                    @csrf
                                    <input type="text" name="ly_do" placeholder="Lý do từ chối" required maxlength="500">
                                    <button class="btn-danger" type="submit">Từ chối</button>
                                </form>
                            @elseif ($baoLoi->trang_thai === 'da_sua')
                                <form method="POST" action="{{ route('staff.quanly.baotri.molai', $baoLoi) }}" class="mgr-filterbar" onsubmit="return confirm('Xác nhận mở lại phòng này?')">
                                    @csrf
                                    <button class="btn-primary" type="submit">Xác nhận mở lại</button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">@include('staff.quan_ly._empty', ['message' => 'Chưa có báo lỗi trong tab này.'])</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $baoLois->links(auth('staff')->user()?->vai_tro === 'quan_ly' ? 'admin.partials.pagination' : null) }}
    </div>
@endsection
