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
        <span class="badge">Phòng & sự cố</span>
        <h2>Điều phối bảo trì phòng</h2>
        <p class="muted">Quản lý xác nhận tạm dừng phòng, từ chối báo nhầm và mở lại phòng sau khi kỹ thuật báo sửa xong.</p>
        <div class="actions">
            @foreach ($tabs as $key => $tabInfo)
                <a class="{{ $tab === $key ? 'btn-primary' : '' }}" href="{{ route('staff.quanly.baotri.danhsach', ['tab' => $key]) }}">
                    {{ $tabInfo['label'] }}
                    @if (($demTheoTab[$key] ?? 0) > 0)
                        <span class="badge">{{ $demTheoTab[$key] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    <div class="panel">
        <table>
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
                            <span class="badge">{{ $nhanTrangThai[$baoLoi->trang_thai] ?? $baoLoi->trang_thai }}</span>
                        </td>
                        <td>
                            <strong>{{ $baoLoi->tieu_de }}</strong><br>
                            <span class="muted">{{ $baoLoi->mo_ta }}</span>
                            @if ($baoLoi->trang_thai === 'tu_choi' && $baoLoi->ly_do_tu_choi)
                                <br><strong>Lý do từ chối:</strong> {{ $baoLoi->ly_do_tu_choi }}
                            @endif

                            @if ($tab === 'cho_xac_nhan')
                                @php $suats = $suatSapToiTheoBaoTri->get($baoLoi->id, collect()); @endphp
                                <div class="work-alert" style="margin-top:10px">
                                    Tạm dừng sẽ chặn bán vé mới cho các suất này. Vé đã bán không tự hủy, cần xử lý riêng.
                                </div>
                                <table>
                                    <tr><th>Phim</th><th>Ngày giờ</th><th>Vé đã thanh toán</th></tr>
                                    @forelse ($suats as $suat)
                                        <tr>
                                            <td>{{ $suat->phim?->ten_phim }}</td>
                                            <td>{{ \Carbon\Carbon::parse($suat->ngay_chieu)->format('d/m/Y') }} {{ substr($suat->gio_bat_dau, 0, 5) }} - {{ substr($suat->gio_ket_thuc, 0, 5) }}</td>
                                            <td>{{ $suat->ve_da_thanh_toan }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3">Không có suất sắp chiếu trong phòng này.</td></tr>
                                    @endforelse
                                </table>
                            @endif
                        </td>
                        <td>{{ $nhanMucDo[$baoLoi->muc_do] ?? $baoLoi->muc_do }}</td>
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
                                Sửa xong: {{ $baoLoi->nhanVienXuLy->ho_ten }}<br>
                                {{ $baoLoi->thoi_gian_hoan_tat?->format('H:i d/m/Y') }}<br>
                            @endif
                            @if ($baoLoi->quanLyMoLai)
                                Mở lại: {{ $baoLoi->quanLyMoLai->ho_ten }}<br>
                                {{ $baoLoi->mo_lai_luc?->format('H:i d/m/Y') }}
                            @endif
                        </td>
                        <td>
                            @if ($baoLoi->trang_thai === 'moi')
                                <form method="POST" action="{{ route('staff.quanly.baotri.tamdung', $baoLoi) }}" class="actions" onsubmit="return confirm('Xác nhận tạm dừng phòng này?')">
                                    @csrf
                                    <button class="btn-primary" type="submit">Xác nhận tạm dừng</button>
                                </form>
                                <form method="POST" action="{{ route('staff.quanly.baotri.tuchoi', $baoLoi) }}" class="actions" onsubmit="return confirm('Từ chối báo lỗi này?')">
                                    @csrf
                                    <input type="text" name="ly_do" placeholder="Lý do từ chối" required maxlength="500">
                                    <button class="btn-danger" type="submit">Từ chối</button>
                                </form>
                            @elseif ($baoLoi->trang_thai === 'da_sua')
                                <form method="POST" action="{{ route('staff.quanly.baotri.molai', $baoLoi) }}" class="actions" onsubmit="return confirm('Xác nhận mở lại phòng này?')">
                                    @csrf
                                    <button class="btn-primary" type="submit">Xác nhận mở lại</button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Chưa có báo lỗi trong tab này.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $baoLois->links(auth('staff')->user()?->vai_tro === 'quan_ly' ? 'admin.partials.pagination' : null) }}
    </div>
@endsection
