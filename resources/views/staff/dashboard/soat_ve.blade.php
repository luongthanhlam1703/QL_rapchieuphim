@extends('layouts.staff')

@section('tieu_de', 'Soát vé')

@section('noi_dung')
    <div class="workflow">
    <style>
        .qr-scanner { max-width: 480px; margin-top: 12px; }
        .qr-scanner[hidden] { display: none; }
        .qr-scanner video { display: block; width: 100%; aspect-ratio: 4 / 3; object-fit: cover; background: #111827; border-radius: 6px; }
        .qr-scan-status { min-height: 20px; margin: 8px 0 0; color: #475569; }
        .qr-scan-error { color: #b91c1c; }
    </style>
    <div class="panel">
        <span class="badge">Kiểm tra vé</span>
        <h2>Soát vé vào phòng chiếu</h2>
        <p class="muted">Quét QR trên vé đã thanh toán hoặc nhập mã vé. Mã đơn tại quầy chỉ dùng ở thu ngân, không dùng để vào phòng.</p>
    </div>

    <div class="panel">
        <form method="GET" action="{{ url('/staff/soat-ve') }}">
            <label style="display:block; font-weight:700; margin-bottom:6px">Mã vé</label>
            <input type="text" name="ma_ve" value="{{ request('ma_ve') }}" autofocus
                   style="width:100%; max-width:420px; min-height:40px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">
            <button type="submit" style="min-height:40px; padding:8px 12px; border-radius:6px; border:0; background:#2563eb; color:white; cursor:pointer;">Kiểm tra</button>
        </form>
        <div class="actions">
            <button class="btn-primary" id="start-qr-scan" type="button">Bật quét QR</button>
            <button id="stop-qr-scan" type="button" disabled>Tắt quét QR</button>
        </div>
        <div class="qr-scanner" id="qr-scanner" data-lookup-url="{{ route('staff.soat_ve') }}" data-lookup-param="ma_ve" data-code-label="mã vé" hidden>
            <video id="qr-camera-preview" autoplay muted playsinline aria-label="Camera quét mã vé"></video>
        </div>
        <p class="qr-scan-status" id="qr-scan-status" role="status" aria-live="polite"></p>
    </div>

    @if ($thongBaoMaDon)
        <div class="panel" role="alert" style="border-color:#fecaca;background:#fef2f2;color:#991b1b">
            <strong>Không thể soát vé</strong>
            <p style="margin-bottom:0">{{ $thongBaoMaDon }}</p>
        </div>
    @elseif (request('ma_ve') && ! $ve)
        <div class="panel" role="alert">
            <h3>Không tìm thấy vé</h3>
            <p class="muted">Kiểm tra lại mã vé đã thanh toán. Phiếu mã đơn tại quầy không phải vé vào phòng.</p>
        </div>
    @endif

    @if ($ve && ($veList ?? collect())->isNotEmpty())
        @php
            $veCoTheSoat = $veList->filter(fn ($item) => $item->trang_thai === 'da_thanh_toan' && ! $item->da_soat_ve);
            $donOnlineHopLe = ! $donThanhToan || in_array($donThanhToan->trang_thai, ['thanh_cong', 'da_thanh_toan'], true);
            $soVeDaHuy = $veList->where('trang_thai', 'da_huy')->count();
        @endphp
        <div class="panel">
            @if (! $donOnlineHopLe)
                <p class="error" role="alert"><strong>Đơn online chưa thanh toán thành công.</strong> Không cho khách vào phòng.</p>
            @elseif ($lyDoKhongTheSoat)
                <p class="error" role="alert"><strong>Chưa thể soát vé:</strong> {{ $lyDoKhongTheSoat }}</p>
            @elseif ($veCoTheSoat->isEmpty() && $soVeDaHuy > 0)
                <p class="error" role="alert"><strong>Vé không hợp lệ:</strong> chưa thanh toán hoặc đã hủy. Không cho khách vào phòng.</p>
            @elseif ($veCoTheSoat->isEmpty())
                <p class="error" role="alert"><strong>Vé đã được soát:</strong> không thể sử dụng lần nữa.</p>
            @else
                <p class="notice" role="status"><strong>{{ $veCoTheSoat->count() }} vé hợp lệ, đã thanh toán.</strong> Kiểm tra phim, suất chiếu và ghế rồi xác nhận soát vé.@if ($soVeDaHuy) {{ $soVeDaHuy }} vé đã hủy không được vào rạp.@endif</p>
            @endif
            <h3>{{ $donThanhToan ? 'Thông tin đơn vé' : 'Thông tin vé' }}</h3>
            @if ($donThanhToan)
                <p><strong>Mã đơn online:</strong> {{ $donThanhToan->ma_don }}</p>
            @endif
            <p><strong>Mã vé:</strong> {{ $veList->pluck('ma_ve')->join(', ') }}</p>
            <p>
                <strong>Khách hàng:</strong>
                @if ($donThanhToan?->khach_ten || $donThanhToan?->khach_email)
                    {{ $donThanhToan->khach_ten ?: 'Khách vãng lai' }} - {{ $donThanhToan->khach_email ?: $donThanhToan->khach_so_dien_thoai }}
                @elseif ($ve->user)
                    {{ $ve->user->name }} - {{ $ve->user->email }}
                @else
                    Khách tại quầy
                @endif
            </p>
            <p><strong>Phim:</strong> {{ $ve->suatChieu->phim->ten_phim }}</p>
            <p>
                <strong>Suất chiếu:</strong>
                {{ \Carbon\Carbon::parse($ve->suatChieu->ngay_chieu)->format('d/m/Y') }}
                {{ \Carbon\Carbon::parse($ve->suatChieu->gio_bat_dau)->format('H:i') }}
            </p>
            <p><strong>Chi nhánh:</strong> {{ $ve->suatChieu->phongChieu->chiNhanh->ten_chi_nhanh }}</p>
            <p><strong>Phòng:</strong> {{ $ve->suatChieu->phongChieu->ten_phong }}</p>
            <p><strong>Ghế:</strong> {{ $veList->pluck('ghe.ky_hieu_ghe')->join(', ') }}</p>

            <div class="work-table"><table>
                <thead>
                    <tr>
                        <th>Mã vé</th><th>Ghế</th><th>Trạng thái</th><th>Vào rạp lúc</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($veList as $item)
                        <tr>
                            <td>{{ $item->ma_ve }}</td>
                            <td>{{ $item->ghe?->ky_hieu_ghe }}</td>
                            <td>
                                @if ($item->trang_thai === 'da_huy') <span class="badge danger">Đã hủy</span>
                                @elseif ($item->da_soat_ve) <span class="badge success">Đã soát</span>
                                @elseif ($item->trang_thai === 'da_thanh_toan') <span class="badge warning">Chưa soát</span>
                                @else <span class="badge danger">Chưa thanh toán</span> @endif
                            </td>
                            <td>{{ $item->soat_luc?->format('d/m/Y H:i:s') ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>

            @if ($donOnlineHopLe && ! $lyDoKhongTheSoat && $veCoTheSoat->isNotEmpty())
                <form method="POST" action="{{ $donThanhToan ? route('staff.soatve.xacnhandon', $donThanhToan) : route('staff.soatve.xacnhan', $ve) }}"
                      onsubmit="return confirm('Xác nhận cho khách vào phòng?');">
                    @csrf
                    <button type="submit" style="min-height:40px; padding:8px 12px; border-radius:6px; border:0; background:#16a34a; color:white; cursor:pointer;">
                        {{ $donThanhToan ? 'Xác nhận soát ' . $veCoTheSoat->count() . ' vé hợp lệ' : 'Xác nhận soát vé' }}
                    </button>
                </form>
            @endif
        </div>
    @endif

    <div class="panel">
        <form method="GET" action="{{ route('staff.soat_ve') }}" class="actions">
            <label for="entry-date"><strong>Thống kê ngày</strong></label>
            <input id="entry-date" type="date" name="ngay" value="{{ $ngay }}">
            <button type="submit">Xem</button>
        </form>
        <div class="work-stats">
            <div class="work-stat"><strong>{{ $soVeChuaSoat }}</strong><span>Vé đã thanh toán, chưa soát cho suất ngày này</span></div>
            <div class="work-stat"><strong>{{ $soVeDaSoat }}</strong><span>Lượt vào rạp ghi nhận trong ngày</span></div>
            @if ($thongKeCaNhan)
                <div class="work-stat"><strong>{{ $thongKeCaNhan['so_ve_da_soat'] }}</strong><span>Tôi đã soát hôm nay</span></div>
            @endif
        </div>
        <h2>Vé chưa soát</h2>
        <div class="work-table"><table>
            <thead><tr><th>Mã vé</th><th>Phim</th><th>Suất chiếu</th><th>Phòng / ghế</th><th>Nguồn</th></tr></thead>
            <tbody>
                @forelse ($veChuaSoat as $item)
                    <tr>
                        <td>{{ $item->ma_ve }}</td>
                        <td>{{ $item->suatChieu?->phim?->ten_phim }}</td>
                        <td>{{ \Carbon\Carbon::parse($item->suatChieu->ngay_chieu)->format('d/m/Y') }} {{ $item->suatChieu->gio_bat_dau }}</td>
                        <td>{{ $item->suatChieu?->phongChieu?->ten_phong }} / {{ $item->ghe?->ky_hieu_ghe }}</td>
                        <td>{{ $item->nguon_dat === 'online' ? 'Online' : 'Tại quầy' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Không có vé đã thanh toán đang chờ soát trong ngày.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $veChuaSoat->links() }}
    </div>

    <div class="panel">
        <h2>Lượt vào rạp trong ngày</h2>
        <div class="work-table"><table>
            <thead><tr><th>Vào rạp lúc</th><th>Mã vé</th><th>Phim</th><th>Phòng / ghế</th><th>Nhân viên soát</th></tr></thead>
            <tbody>
                @forelse ($veDaSoat as $item)
                    <tr>
                        <td>{{ $item->soat_luc?->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $item->ma_ve }}</td>
                        <td>{{ $item->suatChieu?->phim?->ten_phim }}</td>
                        <td>{{ $item->suatChieu?->phongChieu?->ten_phong }} / {{ $item->ghe?->ky_hieu_ghe }}</td>
                        <td>{{ $item->soat_boi ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Chưa ghi nhận lượt vào rạp trong ngày.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $veDaSoat->links() }}
    </div>
    @vite('resources/js/cashier-qr.js')
    </div>
@endsection
