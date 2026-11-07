@extends('layouts.user')

@section('tieu_de', 'Lịch chiếu')

@section('body_class', 'schedule-page')

@section('noi_dung')
    <div class="schedule-shell content-shell">
        <aside class="schedule-panel">
            <div class="schedule-title">Quận trung tâm Đà Nẵng</div>
            @foreach ($quanDaNangs as $quan)
                <a class="area-row {{ $quan['slug'] === $khuVucDangChon?->slug ? 'active' : '' }}"
                   href="{{ url('/lich-chieu?khu_vuc=' . urlencode($quan['slug']) . '&ngay=' . $ngayDangChon->toDateString()) }}">
                    <span>{{ \Illuminate\Support\Str::startsWith($quan['ten'], 'Quận ') ? $quan['ten'] : 'Quận ' . $quan['ten'] }}</span>
                    <span class="area-count">{{ $quan['so_luong'] }}</span>
                </a>
            @endforeach
        </aside>

        <aside class="schedule-panel">
            <div class="cinema-brand">
                <span class="brand-dot">CV</span>
                <span>CineViet Cinemas</span>
            </div>
            @forelse ($chiNhanhs as $chiNhanh)
                <a class="cinema-choice {{ (int) $chiNhanhDangChon?->id === (int) $chiNhanh->id ? 'active' : '' }}"
                   href="{{ url('/lich-chieu?khu_vuc=' . urlencode($khuVucDangChon?->slug ?? '') . '&chi_nhanh_id=' . $chiNhanh->id . '&ngay=' . $ngayDangChon->toDateString()) }}">
                    {{ $chiNhanh->ten_chi_nhanh }}
                </a>
            @empty
                <div class="empty-schedule">Chưa có rạp trong quận này.</div>
            @endforelse
        </aside>

        <section class="schedule-main">
            <form class="date-tabs" method="GET" action="{{ route('lichchieu.danh_sach') }}">
                <input type="hidden" name="khu_vuc" value="{{ $khuVucDangChon?->slug }}">
                <input type="hidden" name="chi_nhanh_id" value="{{ $chiNhanhDangChon?->id }}">
                @foreach ($ngayChieus as $ngay)
                    <button class="date-tab {{ $ngay->isSameDay($ngayDangChon) ? 'active' : '' }}"
                            type="submit"
                            name="ngay"
                            value="{{ $ngay->toDateString() }}"
                            aria-current="{{ $ngay->isSameDay($ngayDangChon) ? 'date' : 'false' }}">
                        <span class="date-day">{{ $ngay->isToday() ? 'Hôm Nay' : $ngay->locale('vi')->isoFormat('dddd') }}</span>
                        <strong>{{ $ngay->format('d/m') }}</strong>
                    </button>
                @endforeach
            </form>

            <p class="schedule-note">ⓘ Nhấn vào suất chiếu để tiến hành mua vé</p>

            @if ($chiNhanhDangChon)
                <div class="cinema-address-box">
                    <strong>{{ $chiNhanhDangChon->ten_chi_nhanh }}</strong> · {{ $ngayDangChon->format('d/m/Y') }}<br>
                    {{ $chiNhanhDangChon->dia_chi }} · <a href="{{ 'https://www.google.com/maps/search/?api=1&query=' . urlencode($chiNhanhDangChon->dia_chi) }}" target="_blank" rel="noopener noreferrer">Bản đồ ↗</a>
                </div>
            @endif

            @forelse ($lichChieus as $danhSachSuat)
                @php
                    $phim = $danhSachSuat->first()->phim;
                @endphp
                <article class="movie-show-card">
                    <div class="show-poster">
                        @if ($phim->poster)
                            <img src="{{ $phim->poster }}" alt="{{ $phim->ten_phim }}">
                        @else
                            <img src="https://images.unsplash.com/photo-1536440136628-849c177e76a1?auto=format&fit=crop&w=240&q=80" alt="{{ $phim->ten_phim }}">
                        @endif
                    </div>
                    <div>
                        <h2>{{ $phim->ten_phim }}</h2>
                        <p class="show-meta">{{ $phim->trang_thai === 'dang_chieu' ? 'Đang chiếu' : 'Sắp chiếu' }} · {{ $phim->thoi_luong }} phút · <a href="{{ $phim->trailer_url ?: url('/phim/' . $phim->id) }}">Trailer</a></p>
                        <p class="show-meta">{{ $phim->tags->where('loai', 'the_loai')->pluck('ten_tag')->join(', ') ?: 'Chưa phân loại' }}</p>
                        <p class="show-format">{{ $danhSachSuat->first()->dinh_dang ?? '2D' }} {{ $danhSachSuat->first()->ngon_ngu_hien_thi ?? 'Phụ đề Việt' }}</p>
                        <div class="time-list">
                            @foreach ($danhSachSuat as $suat)
                                @php
                                    $khaDungService = app(\App\Services\SuatChieuKhaDungService::class);
                                    $lyDoKhoaTrucTiep = $khaDungService->lyDoKhongTheBanTrucTiep($suat);
                                    $khoaOnline30Phut = ! $lyDoKhoaTrucTiep && $khaDungService->dangKhoaOnlineTrongBaMuoiPhutCuoi($suat);
                                @endphp

                                @if ($lyDoKhoaTrucTiep)
                                    <span class="time-btn is-disabled" title="{{ $lyDoKhoaTrucTiep }}" aria-disabled="true">
                                        <span>{{ \Carbon\Carbon::parse($suat->gio_bat_dau)->format('H:i') }}</span>
                                        <span class="time-price">{{ number_format($suat->gia_ve_goc / 1000, 0) }}K</span>
                                    </span>
                                @else
                                    <a class="time-btn {{ $khoaOnline30Phut ? 'is-online-closed' : '' }}"
                                       href="{{ url('/dat-ve/' . $suat->id) }}"
                                       title="{{ $khoaOnline30Phut ? 'Đã ngừng bán online, chỉ mua tại quầy' : 'Đặt vé online' }}">
                                        <span>{{ \Carbon\Carbon::parse($suat->gio_bat_dau)->format('H:i') }}</span>
                                        <span class="time-price">{{ number_format($suat->gia_ve_goc / 1000, 0) }}K</span>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </article>
            @empty
                <div class="schedule-panel empty-schedule">
                    <svg class="empty-schedule-icon" viewBox="0 0 80 64" fill="none" aria-hidden="true">
                        <path d="M8 22a6 6 0 0 1 6-6h9a6 6 0 0 1 6 6v18H8V22Zm23 0a6 6 0 0 1 6-6h8a6 6 0 0 1 6 6v18H31V22Zm23 0a6 6 0 0 1 6-6h8a6 6 0 0 1 6 6v18H54V22Z" fill="currentColor" opacity=".25"/>
                        <path d="M5 34h27v13H5zm23 0h27v13H28zm23 0h27v13H51zM11 47v9m14-9v9m9-9v9m14-9v9m9-9v9m14-9v9" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                    </svg>
                    <h2>Chưa có suất chiếu</h2>
                    <p>Chưa có suất chiếu cho rạp và ngày này. Bạn thử chọn ngày khác hoặc rạp gần bên nhé.</p>
                </div>
            @endforelse
        </section>
    </div>
@endsection
