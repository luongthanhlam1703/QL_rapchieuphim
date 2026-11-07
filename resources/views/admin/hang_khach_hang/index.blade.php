@extends('layouts.admin')

@section('title', 'Quản lý hạng khách hàng')
@section('page_title', 'Quản lý hạng khách hàng')

@push('styles')
<style>
    .admin-list { max-width: 1180px; margin: 0 auto; }
    .list-head { display: flex; justify-content: flex-end; margin-bottom: 16px; }
    .data-table { width: 100%; border-collapse: collapse; background: #fff; }
    .data-table th, .data-table td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: middle; }
    .data-table th { color: #374151; font-size: 13px; text-transform: uppercase; }
    .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 8px 14px; border: 0; border-radius: 6px; font-weight: 800; text-decoration: none; color: #111827; cursor: pointer; }
    .btn-primary { background: #f5b301; } .btn-danger { background: #ef4444; color: #fff; }
    .actions { display: flex; gap: 8px; }
    .badge { display: inline-flex; padding: 5px 9px; border-radius: 999px; background: #dcfce7; color: #166534; font-size: 12px; font-weight: 800; }
    .badge.off { background: #fee2e2; color: #991b1b; }
</style>
@endpush

@section('content')
<section class="admin-list">
    <div class="list-head"><a class="btn btn-primary" href="{{ route('admin.hang.create') }}">Thêm hạng</a></div>
    <table class="data-table">
        <thead><tr><th>Mã hạng</th><th>Tên hạng</th><th>Khoảng chi tiêu</th><th>Ưu đãi đầu tháng</th><th>Thứ tự</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        @forelse ($hangKhachHangs as $hang)
            <tr>
                <td><strong>{{ $hang->ma_hang }}</strong></td><td>{{ $hang->ten_hang }}</td>
                <td>{{ number_format($hang->muc_chi_tieu_tu, 0, ',', '.') }} đ - {{ $hang->muc_chi_tieu_den === null ? 'Không giới hạn' : number_format($hang->muc_chi_tieu_den, 0, ',', '.') . ' đ' }}</td>
                <td>{{ $hang->giam_gia_dau_thang_phan_tram }}% @if ($hang->giam_gia_dau_thang_toi_da !== null) (tối đa {{ number_format($hang->giam_gia_dau_thang_toi_da, 0, ',', '.') }} đ) @endif</td>
                <td>{{ $hang->thu_tu }}</td><td><span class="badge {{ $hang->dang_hoat_dong ? '' : 'off' }}">{{ $hang->dang_hoat_dong ? 'Hoạt động' : 'Đã tắt' }}</span></td>
                <td><div class="actions"><a class="btn btn-primary" href="{{ route('admin.hang.edit', $hang) }}">Sửa</a><form method="POST" action="{{ route('admin.hang.destroy', $hang) }}" onsubmit="return confirm('Xóa hạng khách hàng này?')">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">Xóa</button></form></div></td>
            </tr>
        @empty <tr><td colspan="7">Chưa có hạng khách hàng.</td></tr> @endforelse
        </tbody>
    </table>
    <div style="margin-top:16px">{{ $hangKhachHangs->links('admin.partials.pagination') }}</div>
</section>
@endsection
