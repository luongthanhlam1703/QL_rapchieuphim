@extends('layouts.admin')
@section('title', 'Quản lý mã giảm giá')
@section('page_title', 'Quản lý mã giảm giá')
@push('styles')
<style>
    .admin-list { max-width: 1180px; margin: 0 auto; } .list-head { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
    .search { display: flex; gap: 8px; } .search input { min-width: 280px; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 6px; }
    .data-table { width: 100%; border-collapse: collapse; background: #fff; } .data-table th, .data-table td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: middle; }
    .data-table th { color: #374151; font-size: 13px; text-transform: uppercase; }
    .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 8px 14px; border: 0; border-radius: 6px; background: #e5e7eb; color: #111827; font-weight: 800; text-decoration: none; cursor: pointer; }
    .btn-primary { background: #f5b301; } .btn-danger { background: #ef4444; color: #fff; } .btn-dark { background: #374151; color: #fff; }
    .actions { display: flex; gap: 8px; } .badge { display: inline-flex; padding: 5px 9px; border-radius: 999px; background: #dcfce7; color: #166534; font-size: 12px; font-weight: 800; } .badge.off { background: #fee2e2; color: #991b1b; }
</style>
@endpush
@section('content')
<section class="admin-list">
    <div class="list-head"><form class="search" method="GET"><input name="q" value="{{ $tuKhoa }}" placeholder="Tìm mã hoặc tên chương trình"><button class="btn btn-dark">Tìm</button><a class="btn" href="{{ route('admin.magiamgia.index') }}">Làm mới</a></form><a class="btn btn-primary" href="{{ route('admin.magiamgia.create') }}">Thêm mã</a></div>
    <table class="data-table"><thead><tr><th>Mã giảm giá</th><th>Chương trình</th><th>Đối tượng</th><th>Mức giảm</th><th>Đã dùng</th><th>Thời gian</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
    @forelse ($maGiamGias as $ma)
        <tr><td><strong>{{ $ma->ma_giam_gia }}</strong></td><td>{{ $ma->ten_chuong_trinh }}</td>
            <td>{{ $ma->tenDoiTuong() }}</td>
            <td>{{ $ma->loai_giam === 'phan_tram' ? $ma->gia_tri_giam . '%' : number_format($ma->gia_tri_giam, 0, ',', '.') . ' đ' }} @if ($ma->loai_giam === 'phan_tram' && $ma->giam_toi_da !== null)<br><small>Tối đa {{ number_format($ma->giam_toi_da, 0, ',', '.') }} đ</small>@endif</td>
            <td>{{ $ma->so_luong_da_dung }} / {{ $ma->so_luong ?? 'Không giới hạn' }}</td>
            <td><small>{{ $ma->bat_dau_luc?->format('d/m/Y H:i') ?? 'Không giới hạn' }}<br>đến {{ $ma->ket_thuc_luc?->format('d/m/Y H:i') ?? 'Không giới hạn' }}</small></td>
            <td><span class="badge {{ $ma->dang_hoat_dong ? '' : 'off' }}">{{ $ma->dang_hoat_dong ? 'Hoạt động' : 'Đã tắt' }}</span></td>
            <td><div class="actions"><a class="btn btn-primary" href="{{ route('admin.magiamgia.edit', $ma) }}">Sửa</a><form method="POST" action="{{ route('admin.magiamgia.destroy', $ma) }}" onsubmit="return confirm('Xóa mã giảm giá này?')">@csrf @method('DELETE')<button class="btn btn-danger">Xóa</button></form></div></td></tr>
    @empty <tr><td colspan="8">Chưa có mã giảm giá.</td></tr> @endforelse
    </tbody></table><div style="margin-top:16px">{{ $maGiamGias->links('admin.partials.pagination') }}</div>
</section>
@endsection
