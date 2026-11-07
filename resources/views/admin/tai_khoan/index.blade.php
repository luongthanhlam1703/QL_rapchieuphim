@extends('layouts.admin')

@section('title', 'Quản lý tài khoản')
@section('page_title', 'Quản lý tài khoản')

@push('styles')
<style>
    .account-admin { max-width: 1200px; margin: 0 auto; }
    .toolbar { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 18px; }
    .filters { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .filters input, .filters select { min-height: 40px; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; font: inherit; }
    .filters input { min-width: 280px; }
    .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 8px 14px; border: 0; border-radius: 6px; background: #e5e7eb; color: #111827; font-weight: 800; text-decoration: none; cursor: pointer; }
    .btn-primary { background: #f5b301; } .btn-dark { background: #374151; color: #fff; } .btn-danger { background: #ef4444; color: #fff; }
    .account-table { width: 100%; border-collapse: collapse; background: #fff; }
    .account-table th, .account-table td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: middle; }
    .account-table th { color: #374151; font-size: 12px; text-transform: uppercase; }
    .sub { display: block; color: #64748b; font-size: 12px; margin-top: 3px; }
    .pill { display: inline-flex; padding: 5px 9px; border-radius: 999px; background: #dcfce7; color: #166534; font-size: 12px; font-weight: 800; }
    .pill.off { background: #fee2e2; color: #991b1b; }
    .actions { display: flex; align-items: center; gap: 8px; }
    @media (max-width: 900px) { .toolbar { align-items: stretch; flex-direction: column; } .account-table { display: block; overflow-x: auto; } }
</style>
@endpush

@section('content')
<section class="account-admin">
    <div class="toolbar">
        <form class="filters" method="GET" action="{{ route('admin.taikhoan.index') }}">
            @foreach (request()->only('loai', 'vai_tro') as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <input name="q" value="{{ request('q') }}" placeholder="Tìm tên, email hoặc số điện thoại" aria-label="Tìm tên, email hoặc số điện thoại">
            @if (request('loai') !== 'khach_hang' && request('vai_tro') !== 'khach_hang')
                <select name="chi_nhanh_id" aria-label="Chi nhánh làm việc">
                    <option value="">Tất cả chi nhánh</option>
                    @foreach ($chiNhanhs as $chiNhanh)
                        <option value="{{ $chiNhanh->id }}" @selected((string) request('chi_nhanh_id') === (string) $chiNhanh->id)>{{ $chiNhanh->ten_chi_nhanh }}</option>
                    @endforeach
                </select>
            @endif
            <button class="btn btn-dark" type="submit">Lọc</button><a class="btn" href="{{ route('admin.taikhoan.index', request()->only('loai', 'vai_tro')) }}">Làm mới</a>
        </form>
        <a class="btn btn-primary" href="{{ route('admin.taikhoan.create') }}">Thêm tài khoản</a>
    </div>

    <table class="account-table"><thead><tr><th>Tài khoản</th><th>Liên hệ</th><th>Vai trò</th><th>Chi nhánh</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead><tbody>
    @forelse ($taiKhoans as $taiKhoan)
        <tr>
            <td><strong>{{ $taiKhoan['ten'] }}</strong><span class="sub">{{ $taiKhoan['loai'] === 'khach_hang' ? 'Khách hàng' : 'Nhân viên' }} #{{ $taiKhoan['id'] }}</span></td>
            <td>{{ $taiKhoan['email'] }}<span class="sub">{{ $taiKhoan['so_dien_thoai'] ?: 'Chưa có SĐT' }}</span></td>
            <td>{{ $taiKhoan['vai_tro'] }}</td><td>{{ $taiKhoan['chi_nhanh'] ?: 'Không áp dụng' }}</td>
            <td><span class="pill {{ $taiKhoan['trang_thai'] === 'da_nghi' ? 'off' : '' }}">{{ $taiKhoan['trang_thai'] === 'da_nghi' ? 'Đã nghỉ' : 'Hoạt động' }}</span></td>
            <td>{{ $taiKhoan['created_at']?->format('d/m/Y') }}</td>
            <td><div class="actions"><a class="btn btn-primary" href="{{ route('admin.taikhoan.edit', [$taiKhoan['loai'], $taiKhoan['id']]) }}">Sửa</a><form method="POST" action="{{ route('admin.taikhoan.destroy', [$taiKhoan['loai'], $taiKhoan['id']]) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa tài khoản này?')">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">Xóa</button></form></div></td>
        </tr>
    @empty <tr><td colspan="7">Không tìm thấy tài khoản phù hợp.</td></tr> @endforelse
    </tbody></table>
    <div style="margin-top:16px">{{ $taiKhoans->links('admin.partials.pagination') }}</div>
</section>
@endsection
