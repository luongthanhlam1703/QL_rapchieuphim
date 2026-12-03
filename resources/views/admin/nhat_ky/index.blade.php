@extends('layouts.admin')
@section('title', 'Nhật ký quản trị')
@section('page_title', 'Nhật ký quản trị')
@section('content')
    <section class="panel">
        <form method="GET" action="{{ route('admin.nhatky.index') }}" class="actions">
            <label>Loại thay đổi
                <select name="doi_tuong">
                    <option value="">Tất cả</option>
                    @foreach (\App\Models\NhatKyQuanTri::DOI_TUONG as $ma => $ten)
                        <option value="{{ $ma }}" @selected($doiTuong === $ma)>{{ $ten }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit">Lọc</button>
        </form>
        <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Thời gian</th><th>Admin</th><th>Đối tượng</th><th>Thao tác</th><th>Thay đổi</th></tr></thead>
                <tbody>
                    @forelse ($nhatKy as $log)
                        <tr>
                            <td>{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $log->nguoi_thuc_hien }}</td>
                            <td>{{ \App\Models\NhatKyQuanTri::DOI_TUONG[$log->doi_tuong] ?? $log->doi_tuong }} · #{{ $log->doi_tuong_id }}</td>
                            <td>{{ ['tao' => 'Tạo', 'sua' => 'Sửa', 'xoa' => 'Xóa', 'huy' => 'Hủy'][$log->thao_tac] }}</td>
                            <td><details><summary>Xem trước và sau</summary>
                                @foreach (['Trước' => $log->truoc, 'Sau' => $log->sau] as $nhan => $giaTri)
                                    <p><strong>{{ $nhan }}</strong></p>
                                    @if ($giaTri === null)
                                        <p>—</p>
                                    @else
                                        <dl>
                                            @foreach ($giaTri as $cot => $giaTriCot)
                                                <dt>{{ str_replace('_', ' ', $cot) }}</dt><dd>{{ $giaTriCot === null ? '—' : $giaTriCot }}</dd>
                                            @endforeach
                                        </dl>
                                    @endif
                                @endforeach
                            </details></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Chưa có thay đổi phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $nhatKy->links('admin.partials.pagination') }}
    </section>
@endsection
