@foreach($caChuaKetThuc as $ca)
<div class="panel staff-current-shift"><div><span class="badge">{{ $ca->tinhTrang() }}</span><h2>Ca ngày {{ $ca->ngay_lam->format('d/m/Y') }}</h2><p>Bắt đầu: {{ $ca->bat_dau_thuc_te->format('H:i d/m') }} · Dự kiến {{ substr($ca->gio_bat_dau,0,5) }}–{{ substr($ca->gio_ket_thuc,0,5) }}</p></div><form method="POST" action="{{ route('staff.ca.ghinhan',$ca) }}">@csrf<input type="hidden" name="thao_tac" value="ket_thuc"><button class="btn-primary">Kết thúc ca</button></form></div>
@endforeach
@if(auth('staff')->user()->vai_tro==='thu_ngan')<div class="panel"><p>{{ $donChoThanhToan }} đơn tại quầy đang chờ thanh toán.</p><a class="btn" href="{{ route('staff.thungan.index') }}">Mở danh sách đơn</a></div>@endif
<section class="panel"><h2>Lịch làm việc của tôi</h2><p class="muted">Bấm bắt đầu khi đến giờ ca. Kết thúc ca sẽ dừng quyền thao tác nghiệp vụ. Yêu cầu xin nghỉ/đổi ca cần được quản lý duyệt.</p>
<form method="GET" action="{{ route('staff.ca_cua_toi') }}" class="actions staff-date-filter"><label>Từ ngày <input type="date" name="tu_ngay" value="{{ $tuNgay }}"></label><label>Đến ngày <input type="date" name="den_ngay" value="{{ $denNgay }}"></label><button class="btn-primary">Xem lịch</button></form></section>
<section class="panel staff-shift-table"><table><thead><tr><th>Ngày / chi nhánh</th><th>Giờ dự kiến</th><th>Tình trạng thực tế</th><th>Thao tác</th></tr></thead><tbody>
@forelse($phanCas as $ca)<tr><td><strong>{{ $ca->ngay_lam->format('d/m/Y') }}</strong><br>{{ $ca->chiNhanh?->ten_chi_nhanh }}</td><td>{{ substr($ca->gio_bat_dau,0,5) }}–{{ substr($ca->gio_ket_thuc,0,5) }}<br><span class="muted">{{ $ca->ghi_chu }}</span></td><td><span class="badge">{{ $ca->tinhTrang() }}</span><br><small>{{ $ca->bat_dau_thuc_te ? 'Vào: '.$ca->bat_dau_thuc_te->format('H:i') : '' }} {{ $ca->ket_thuc_thuc_te ? '· Ra: '.$ca->ket_thuc_thuc_te->format('H:i') : '' }}</small></td><td>
@if($ca->trongKhungGio() && !$ca->bat_dau_thuc_te)<form method="POST" action="{{ route('staff.ca.ghinhan',$ca) }}">@csrf<input type="hidden" name="thao_tac" value="bat_dau"><button class="btn-primary">Bắt đầu ca</button></form>
@elseif(!$ca->bat_dau_thuc_te && now()->lt($ca->batDauDuKien()) && $ca->trang_thai==='di_lam')
<details class="staff-request-form"><summary>Xin nghỉ / đổi ca</summary><form method="POST" action="{{ route('staff.ca.yeucau',$ca) }}">@csrf
<label>Loại yêu cầu<select name="loai" required><option value="nghi">Xin nghỉ ca này</option><option value="doi_ca">Chuyển ca cho đồng nghiệp</option></select></label>
<label>Người nhận ca (khi đổi ca)<select name="nhan_vien_thay_id"><option value="">Chọn đồng nghiệp cùng vai trò</option>@foreach($nguoiThays as $nguoi)<option value="{{ $nguoi->id }}">{{ $nguoi->ho_ten }}</option>@endforeach</select></label>
<label>Lý do<textarea name="ly_do" rows="3" maxlength="1000" required></textarea></label><button class="btn-primary">Gửi quản lý</button></form></details>
@else<span class="muted">{{ $ca->ket_thuc_thuc_te ? 'Đã ghi nhận kết thúc' : 'Xem tình trạng ca' }}</span>@endif
</td></tr>@empty<tr><td colspan="4">Chưa có ca trong khoảng ngày này.</td></tr>@endforelse
</tbody></table></section>
<section class="panel"><h2>Yêu cầu đã gửi</h2>
@forelse($yeuCaus as $yc)<article class="staff-request-history"><strong>{{ $yc->loai==='nghi' ? 'Xin nghỉ' : 'Đổi ca' }} · {{ \Carbon\Carbon::parse($yc->ca_goc['ngay_lam'])->format('d/m/Y') }}</strong> <span class="badge">{{ ['cho_duyet'=>'Chờ duyệt','da_duyet'=>'Đã duyệt','tu_choi'=>'Từ chối'][$yc->trang_thai] }}</span><p>{{ $yc->ly_do }}</p>@if($yc->nhanVienThay)<p>Người nhận ca: {{ $yc->nhanVienThay->ho_ten }}</p>@endif @if($yc->phan_hoi)<p>Phản hồi quản lý: {{ $yc->phan_hoi }}</p>@endif</article>
@empty<p class="muted">Bạn chưa gửi yêu cầu nào.</p>@endforelse
@if ($yeuCaus->hasPages())
<nav class="actions" aria-label="Trang yêu cầu ca">
@if ($yeuCaus->previousPageUrl())<a href="{{ $yeuCaus->previousPageUrl() }}">Trang trước</a>@endif
<span>Trang {{ $yeuCaus->currentPage() }} / {{ $yeuCaus->lastPage() }}</span>
@if ($yeuCaus->nextPageUrl())<a href="{{ $yeuCaus->nextPageUrl() }}">Trang sau</a>@endif
</nav>
@endif</section>
