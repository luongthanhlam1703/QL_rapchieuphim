@extends('layouts.staff')

@section('tieu_de', 'Nhan vien dich vu')

@section('noi_dung')
    <div class="panel">
        <span class="badge">Bap nuoc</span>
        <h2>Combo can chuan bi va giao</h2>
        <p class="muted">Chi hien combo cua ve da thanh toan. Combo chua thanh toan se chua duoc giao.</p>

        @if ($thongKeCaNhan)
            <form method="GET" action="{{ route('staff.dich_vu') }}" class="actions">
                @if ($tuKhoa)
                    <input type="hidden" name="q" value="{{ $tuKhoa }}">
                @endif
                <input type="hidden" name="trang_thai" value="{{ $trangThai }}">
                <label for="service-stat-date"><strong>Hôm nay của tôi</strong></label>
                <input id="service-stat-date" type="date" name="ngay_thong_ke" value="{{ $ngayThongKe }}">
                <button type="submit">Xem</button>
            </form>
            <div class="work-stats">
                <div class="work-stat"><strong>{{ $thongKeCaNhan['so_phan'] }}</strong><span>Phần đã giao</span></div>
                <div class="work-stat"><strong>{{ $thongKeCaNhan['so_dong_combo'] }}</strong><span>Dòng combo</span></div>
                <div class="work-stat"><strong>{{ number_format($thongKeCaNhan['gia_tri'], 0, ',', '.') }} VND</strong><span>Giá trị đã giao</span></div>
            </div>
        @endif

        <form method="GET" action="{{ url('/staff/dich-vu') }}" class="actions">
            <input type="hidden" name="ngay_thong_ke" value="{{ $ngayThongKe }}">
            <input type="text" name="q" value="{{ $tuKhoa }}" placeholder="Ma ve, phim, combo">
            <select name="trang_thai">
                <option value="chua_giao" {{ $trangThai === 'chua_giao' ? 'selected' : '' }}>Chua giao</option>
                <option value="da_giao" {{ $trangThai === 'da_giao' ? 'selected' : '' }}>Da giao</option>
                <option value="tat_ca" {{ $trangThai === 'tat_ca' ? 'selected' : '' }}>Tat ca</option>
            </select>
            <button class="btn-primary" type="submit">Loc</button>
            <a href="{{ url('/staff/dich-vu') }}">Lam moi</a>
            <a class="btn-primary" href="{{ url('/staff/dich-vu/tra-cuu') }}">Tra cuu ma ve</a>
        </form>
    </div>

    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Ma ve</th>
                    <th>Khach</th>
                    <th>Phim/Ghe</th>
                    <th>Combo</th>
                    <th>So luong</th>
                    <th>Trang thai</th>
                    <th>Thao tac</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($veCombos as $veCombo)
                    <tr>
                        <td>{{ $veCombo->ve->ma_ve }}</td>
                        <td>
                            @if ($veCombo->ve->user)
                                {{ $veCombo->ve->user->name }}<br>{{ $veCombo->ve->user->email }}
                            @else
                                Khach tai quay
                            @endif
                        </td>
                        <td>
                            {{ $veCombo->ve->suatChieu->phim->ten_phim }}<br>
                            {{ $veCombo->ve->suatChieu->phongChieu->ten_phong }} - {{ $veCombo->ve->ghe->ky_hieu_ghe }}
                        </td>
                        <td>{{ $veCombo->comboDichVu->ten_combo }}</td>
                        <td>{{ $veCombo->so_luong }}</td>
                        <td>
                            @if ($veCombo->da_giao)
                                Da giao
                                @if ($veCombo->thoi_gian_giao)
                                    <br>{{ \Carbon\Carbon::parse($veCombo->thoi_gian_giao)->format('d/m/Y H:i') }}
                                @endif
                            @else
                                Chua giao
                            @endif
                        </td>
                        <td>
                            @if (! $veCombo->da_giao)
                                <form method="POST" action="{{ route('staff.dichvu.giao', $veCombo) }}" onsubmit="return confirm('Xac nhan da giao combo nay?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn-primary" type="submit">Da giao</button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Khong co combo phu hop.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $veCombos->links() }}
    </div>
@endsection
