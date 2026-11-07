@extends('layouts.staff')

@section('tieu_de', 'Tra cuu combo theo ma ve')

@section('noi_dung')
    <div class="panel">
        <span class="badge">Tra cuu combo</span>
        <h2>Nhap ma ve, email hoac so dien thoai</h2>
        <form method="GET" action="{{ url('/staff/dich-vu/tra-cuu') }}" class="actions">
            <input type="text" name="ma_ve" value="{{ request('ma_ve') }}" placeholder="Ma ve / email / so dien thoai" autofocus>
            <button class="btn-primary" type="submit">Kiem tra</button>
            <a href="{{ url('/staff/dich-vu') }}">Danh sach combo</a>
        </form>
    </div>

    @if (request('ma_ve') && ! $ve)
        <div class="panel">
            <h3>Khong tim thay ve</h3>
            <p class="muted">Kiem tra lai ma ve, email hoac so dien thoai khach da nhap khi thanh toan.</p>
        </div>
    @endif

    @if ($ve)
        <div class="panel">
            <span class="badge">{{ $ve->trang_thai }}</span>
            <h2>Ma ve: {{ $ve->ma_ve }}</h2>
            <table>
                <tr>
                    <th>Khach</th>
                    <td>
                        @if ($ve->user)
                            {{ $ve->user->name }} - {{ $ve->user->email }}
                            @if ($ve->user->so_dien_thoai)
                                - {{ $ve->user->so_dien_thoai }}
                            @endif
                        @elseif ($ve->khach_email || $ve->khach_so_dien_thoai)
                            {{ $ve->khach_ten ?: 'Khach vang lai' }}<br>
                            {{ $ve->khach_email ?: 'Chua co email' }} - {{ $ve->khach_so_dien_thoai ?: 'Chua co SDT' }}
                        @else
                            Khach tai quay
                        @endif
                    </td>
                </tr>
                <tr><th>Phim</th><td>{{ $ve->suatChieu->phim->ten_phim }}</td></tr>
                <tr><th>Phong/Ghe</th><td>{{ $ve->suatChieu->phongChieu->ten_phong }} - {{ $ve->ghe->ky_hieu_ghe }}</td></tr>
                <tr><th>Chi nhanh</th><td>{{ $ve->suatChieu->phongChieu->chiNhanh->ten_chi_nhanh }}</td></tr>
            </table>
        </div>

        <div class="panel">
            <h3>Combo cua ve</h3>
            @if ($ve->veCombos->isEmpty())
                <p>Ve nay khong mua combo.</p>
            @elseif ($ve->trang_thai !== 'da_thanh_toan')
                <p style="color:#b91c1c"><strong>Khong giao combo:</strong> Ve chua thanh toan hoac da huy.</p>
            @endif

            @if ($ve->veCombos->isNotEmpty())
                <table>
                    <thead>
                        <tr>
                            <th>Combo</th>
                            <th>So luong</th>
                            <th>Trang thai</th>
                            <th>Thao tac</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ve->veCombos as $veCombo)
                            <tr>
                                <td>{{ $veCombo->comboDichVu->ten_combo }}</td>
                                <td>{{ $veCombo->so_luong }}</td>
                                <td>{{ $veCombo->da_giao ? 'Da giao' : 'Chua giao' }}</td>
                                <td>
                                    @if ($ve->trang_thai === 'da_thanh_toan' && ! $veCombo->da_giao)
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
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
@endsection
