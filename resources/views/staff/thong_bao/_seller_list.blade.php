@forelse ($thongBaos as $thongBao)
    <article class="seller-notification" data-notification-id="{{ $thongBao->id }}">
        <h3>{{ $thongBao->data['tieu_de'] ?? 'Thông báo' }} @unless ($thongBao->read_at)<span class="badge warning" data-unread-label>Chưa đọc</span>@endunless</h3>
        <p class="seller-notification-body">{{ $thongBao->data['noi_dung'] ?? '' }}</p>
        <p class="muted">{{ $thongBao->created_at->format('d/m/Y H:i') }} · {{ $thongBao->data['nguoi_gui'] ?? 'Hệ thống' }}</p>
        @if (($thongBao->data['loai'] ?? '') === 'combo_can_chuan_bi')
            <p><a data-service-order href="{{ route('staff.dichvu.tracuu', ['ma_ve' => $thongBao->data['ma_dat_ve']]) }}">Mở đơn và chuẩn bị combo</a></p>
        @endif
        @unless ($thongBao->read_at)
            <button type="button" data-read-notification="{{ route('staff.thongbao.doc', $thongBao->id) }}">Đánh dấu đã đọc</button>
        @endunless
    </article>
@empty
    <p class="seller-empty">Chưa có thông báo.</p>
@endforelse
@if ($thongBaos->hasPages())
    <nav class="seller-notification-pagination" aria-label="Trang thông báo">
        @if ($thongBaos->previousPageUrl())<button type="button" data-notification-page="{{ $thongBaos->previousPageUrl() }}">Trang trước</button>@endif
        <span>Trang {{ $thongBaos->currentPage() }} / {{ $thongBaos->lastPage() }}</span>
        @if ($thongBaos->nextPageUrl())<button type="button" data-notification-page="{{ $thongBaos->nextPageUrl() }}">Trang sau</button>@endif
    </nav>
@endif
