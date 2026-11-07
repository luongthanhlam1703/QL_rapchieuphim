@extends('layouts.staff')
@section('tieu_de', 'Thông báo của tôi')
@section('noi_dung')
<div class="panel">
    <h2>Thông báo của tôi</h2>
    <p class="muted">Bạn có thể xem thông báo kể cả ngoài giờ ca làm việc.</p>
    @forelse ($thongBaos as $thongBao)
        <article class="task" style="margin-bottom:12px">
            <h3>{{ $thongBao->data['tieu_de'] ?? 'Thông báo' }} @unless ($thongBao->read_at)<span class="badge">Chưa đọc</span>@endunless</h3>
            <p style="white-space:pre-wrap">{{ $thongBao->data['noi_dung'] ?? '' }}</p>
            <p class="muted">{{ $thongBao->created_at->format('d/m/Y H:i') }} · {{ $thongBao->data['nguoi_gui'] ?? 'Hệ thống' }}</p>
            @if (($thongBao->data['loai'] ?? '') === 'phan_ca')
                <a class="btn" href="{{ route('staff.ca_cua_toi', ['tu_ngay' => $thongBao->data['ngay_lam'], 'den_ngay' => $thongBao->data['ngay_lam']]) }}">Xem lịch ca</a>
            @endif
            @unless ($thongBao->read_at)
                <form method="POST" action="{{ route('staff.thongbao.doc', $thongBao->id) }}" style="display:inline">@csrf @method('PATCH')<button type="submit">Đánh dấu đã đọc</button></form>
            @endunless
        </article>
    @empty
        <p>Chưa có thông báo.</p>
    @endforelse
    {{ $thongBaos->links(auth('staff')->user()?->vai_tro === 'quan_ly' ? 'admin.partials.pagination' : null) }}
</div>
@endsection
