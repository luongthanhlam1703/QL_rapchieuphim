<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ThanhToanOnline;
use App\Models\DatBaoPhong;
use App\Models\HoanTienTaiQuay;
use App\Models\PhieuHoanTien;
use App\Services\HoanTienTaiQuayService;
use App\Services\HuyVeService;
use App\Models\User;
use App\Models\Ve;
use App\Models\NhanVien;
use App\Models\VeCombo;
use App\Notifications\StaffNotification;
use App\Notifications\VeNotification;
use Illuminate\Validation\ValidationException;
use App\Services\SuatChieuKhaDungService;
use App\Services\ThongKeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ThuNganController extends Controller
{
    public function index(Request $request, ThongKeService $thongKeService)
    {
        $duLieuThongKe = $request->validate(['ngay_thong_ke' => 'nullable|date_format:Y-m-d']);
        $tuKhoa = trim((string) $request->query('q', ''));
        $tab = in_array($request->query('tab'), ['hoan_tat', 'can_hoan_tien', 'da_hoan', 'tat_ca'], true)
            ? $request->query('tab')
            : 'cho_xu_ly';
        $ngayThongKe = $duLieuThongKe['ngay_thong_ke'] ?? now()->toDateString();

        $nhanVien = auth('staff')->user();
        $maBaoPhong = Str::upper($tuKhoa);
        if (preg_match('/^BP-[A-Z0-9]{14}$/D', $maBaoPhong)) {
            $don = DatBaoPhong::where('chi_nhanh_id', $nhanVien->chi_nhanh_id)->where('ma_don', $maBaoPhong)->first();
            if (! $don) {
                return redirect()->route('staff.thungan.index')->withErrors(['q' => 'Không tìm thấy đơn bao phòng tại chi nhánh này.']);
            }

            return redirect()->route('staff.thungan.baophong.index', ['ma_don' => $don->ma_don]);
        }
        if ($tab === 'can_hoan_tien') {
            return redirect()->route('staff.thungan.hoantien.index');
        }
        app(HuyVeService::class)->chotHuyHetHan();
        $thongKeCaNhan = $nhanVien->vai_tro !== 'admin' && $nhanVien->chi_nhanh_id
            ? $thongKeService->thongKeThuNgan($nhanVien->id, $nhanVien->chi_nhanh_id, $ngayThongKe, $ngayThongKe)
            : null;
        $taiChiNhanh = fn () => Ve::query()->when($nhanVien->vai_tro !== 'admin', function ($query) use ($nhanVien) {
            $query->whereHas('suatChieu.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $nhanVien->chi_nhanh_id));
        });
        $soDonDaTao = $taiChiNhanh()->where('nguon_dat', 'truc_tiep')->count(DB::raw('DISTINCT COALESCE(ma_dat_ve, ma_ve)'));
        $soDonDaThu = $taiChiNhanh()->where('nguon_dat', 'truc_tiep')->whereNotNull('thu_luc')->count(DB::raw('DISTINCT COALESCE(ma_dat_ve, ma_ve)'));
        $soDonChoXuLy = $taiChiNhanh()
            ->where('nguon_dat', 'truc_tiep')
            ->where('trang_thai', 'cho_thanh_toan')
            ->count(DB::raw('DISTINCT COALESCE(ma_dat_ve, ma_ve)'));
        $thongKeHoanTien = $nhanVien->vai_tro === 'admin' || $nhanVien->chi_nhanh_id
            ? $thongKeService->tienChoHoanTra($nhanVien->vai_tro === 'admin' ? null : $nhanVien->chi_nhanh_id)
            : ['so_ve' => 0, 'so_tien' => 0];

        $query = $taiChiNhanh()
            ->when($tuKhoa, function ($query) use ($tuKhoa) {
                $query->where(function ($q) use ($tuKhoa) {
                    $q->where('ma_dat_ve', 'like', "%{$tuKhoa}%")
                        ->orWhere('ma_ve', 'like', "%{$tuKhoa}%")
                        ->orWhere('so_dien_thoai_khach', 'like', "%{$tuKhoa}%")
                        ->orWhereHas('suatChieu.phim', fn ($phim) => $phim->where('ten_phim', 'like', "%{$tuKhoa}%"));
                });
            });

        if ($tuKhoa !== '') {
            $donKhopMa = (clone $query)
                ->where(function ($query) use ($tuKhoa): void {
                    $query->where('ma_dat_ve', $tuKhoa)->orWhere('ma_ve', $tuKhoa);
                })
                ->first();

            if ($donKhopMa) {
                return redirect()->route('staff.thungan.chitiet', $donKhopMa);
            }
        }

        if ($tab === 'cho_xu_ly') {
            $query->where('nguon_dat', 'truc_tiep')->where('trang_thai', 'cho_thanh_toan');
        } elseif ($tab === 'da_hoan') {
            $query->whereHas('hoanTien');
        } elseif ($tab !== 'tat_ca') {
            $query->whereIn('trang_thai', ['da_thanh_toan', 'da_huy']);
        }

        $daiDienDonHang = (clone $query)->selectRaw('MIN(id)')->groupByRaw('COALESCE(ma_dat_ve, ma_ve)');
        $veList = Ve::with('user', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe', 'veCombos.comboDichVu')
            ->whereIn('id', $daiDienDonHang)->latest()->paginate(15)->withQueryString();

        $tongHopDon = [];
        foreach ($veList as $row) {
            $orderTickets = $taiChiNhanh()->with('hoanTien')->where('nguon_dat', $row->nguon_dat)
                ->when($row->ma_dat_ve, fn ($q) => $q->where('ma_dat_ve', $row->ma_dat_ve), fn ($q) => $q->whereKey($row->id))->get();
            $tongHopDon[$row->id] = ['so_ve' => $orderTickets->count(), 'da_hoan' => $orderTickets->filter(fn ($t) => $t->hoanTien !== null)->count(),
                'so_tien_hoan' => (int) $orderTickets->sum(fn ($t) => $t->hoanTien?->so_tien ?? 0), 'tong_tien' => (int) $orderTickets->sum('tong_tien')];
        }
        return view('staff.thu_ngan.danh_sach', compact('veList', 'tuKhoa', 'tab', 'soDonChoXuLy', 'thongKeHoanTien', 'ngayThongKe', 'thongKeCaNhan', 'tongHopDon', 'soDonDaTao', 'soDonDaThu'));
    }

    public function danhSachHoanTien(Request $request)
    {
        $chiNhanhId = $this->chiNhanhXuLyHoanTien();
        app(HuyVeService::class)->chotHuyHetHan();
        $tab = $request->validate(['tab' => 'nullable|in:can_hoan,da_xu_ly'])['tab'] ?? 'can_hoan';
        $query = PhieuHoanTien::query()->when($chiNhanhId !== null, fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId));
        $canHoan = (clone $query)->canXuLy()->count();
        $phieus = $query->with('ve.suatChieu.phim', 've.ghe', 'vesNhom.ghe', 'user.bankLink', 'nhanVienXuLy')
            ->when($tab === 'can_hoan', fn ($q) => $q->canXuLy(), fn ($q) => $q->whereIn('trang_thai', ['da_hoan', 'tu_choi']))
            ->latest('id')->paginate(15)->withQueryString();

        return response()->view('staff.thu_ngan.phieu_hoan_tien', compact('phieus', 'tab', 'canHoan'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function nhanPhieuHoanTien(PhieuHoanTien $phieu)
    {
        $this->kiemTraChiNhanhPhieu($phieu);
        $daNhan = PhieuHoanTien::whereKey($phieu->id)->where('trang_thai', 'cho_xu_ly')->update([
            'trang_thai' => 'dang_xu_ly', 'nhan_vien_xu_ly_id' => auth('staff')->id(), 'nhan_xu_ly_luc' => now(),
        ]);

        return $daNhan ? back()->with('thongbao', 'Đã nhận phiếu hoàn tiền.')
            : back()->withErrors(['loi' => 'Phiếu này đã được nhận hoặc đã xử lý.']);
    }

    public function hoanTatPhieuHoanTien(Request $request, PhieuHoanTien $phieu)
    {
        $this->kiemTraChiNhanhPhieu($phieu);
        abort_unless((int) $phieu->nhan_vien_xu_ly_id === (int) auth('staff')->id(), 403);
        if ($phieu->trang_thai !== 'dang_xu_ly') {
            return back()->withErrors(['loi' => 'Phiếu không còn ở trạng thái đang xử lý.']);
        }
        if ($phieu->phuong_thuc === 'tien_mat') {
            $request->validate(['xac_nhan_tien_mat' => ['accepted']], [
                'xac_nhan_tien_mat.accepted' => 'Vui lòng xác nhận đã trả tiền mặt cho khách.',
            ]);
            return $this->chotPhieuHoanTien($phieu, 'da_hoan');
        }
        $data = $request->validate(['chung_tu_hoan' => 'required|string|max:100']);

        return $this->chotPhieuHoanTien($phieu, 'da_hoan', maThamChieu: $data['chung_tu_hoan']);
    }

    public function tuChoiPhieuHoanTien(Request $request, PhieuHoanTien $phieu)
    {
        $this->kiemTraChiNhanhPhieu($phieu);
        abort_unless((int) $phieu->nhan_vien_xu_ly_id === (int) auth('staff')->id(), 403);
        $data = $request->validate(['ghi_chu_xu_ly' => ['required', 'string', 'max:500']], [
            'ghi_chu_xu_ly.required' => 'Vui lòng nhập lý do từ chối.',
        ]);

        return $this->chotPhieuHoanTien($phieu, 'tu_choi', $data['ghi_chu_xu_ly']);
    }

    public function taiAnhPhieuHoanTien(PhieuHoanTien $phieu)
    {
        $this->kiemTraChiNhanhPhieu($phieu);
        $disk = Storage::disk('local');
        abort_unless($phieu->anh_minh_chung && $disk->exists($phieu->anh_minh_chung), 404);

        return $disk->download($phieu->anh_minh_chung);
    }

    private function chotPhieuHoanTien(PhieuHoanTien $phieu, string $trangThai, ?string $ghiChu = null, ?string $maThamChieu = null)
    {
        return DB::transaction(function () use ($phieu, $trangThai, $ghiChu, $maThamChieu) {
            $khachHang = $phieu->user_id ? User::whereKey($phieu->user_id)->lockForUpdate()->first() : null;
            $phieu = PhieuHoanTien::lockForUpdate()->findOrFail($phieu->id);
            $this->kiemTraChiNhanhPhieu($phieu);
            abort_unless((int) $phieu->nhan_vien_xu_ly_id === (int) auth('staff')->id(), 403);
            if ($phieu->trang_thai !== 'dang_xu_ly') {
                return back()->withErrors(['loi' => 'Phiếu không còn ở trạng thái đang xử lý.']);
            }
            $daHoan = $trangThai === 'da_hoan';
            $phieu->update(['trang_thai' => $trangThai, 'hoan_tat_luc' => now(),
                'ma_giao_dich_hoan' => $maThamChieu, 'ghi_chu_xu_ly' => $ghiChu]);
            $khachHang?->dongBoChiTieuTuVe();
            $thongBao = $daHoan ? 'Đã hoàn '.number_format($phieu->so_tien_hoan, 0, ',', '.').' đ.'
                : 'Yêu cầu hoàn tiền bị từ chối. Lý do: '.$ghiChu;
            if ($maThamChieu) {
                $thongBao .= ' Mã tham chiếu: '.$maThamChieu.'.';
            }
            $phieu->user?->notify(new VeNotification($daHoan ? 'Đã hoàn tiền vé' : 'Từ chối hoàn tiền vé',
                $thongBao, $phieu->ve, 'hoan_tien'));

            return back()->with('thongbao', $thongBao);
        }, 3);
    }

    private function chiNhanhXuLyHoanTien(): ?int
    {
        $nhanVien = auth('staff')->user();
        abort_if($nhanVien->vai_tro !== 'admin' && ! $nhanVien->chi_nhanh_id, 403, 'Tài khoản chưa được phân công chi nhánh.');

        return $nhanVien->vai_tro === 'admin' ? null : (int) $nhanVien->chi_nhanh_id;
    }

    private function kiemTraChiNhanhPhieu(PhieuHoanTien $phieu): void
    {
        $chiNhanhId = $this->chiNhanhXuLyHoanTien();
        abort_if($chiNhanhId !== null && $chiNhanhId !== (int) $phieu->chi_nhanh_id, 403, 'Phiếu không thuộc chi nhánh của bạn.');
    }

    public function chiTiet(Ve $ve)
    {
        $ve->load('user', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'suatChieu.phongChieu.ghes');
        $this->kiemTraChiNhanh($ve);
        $maDon = $ve->ma_dat_ve ?: $ve->ma_ve;
        $veList = Ve::with('ghe', 'veCombos.comboDichVu', 'hoanTien.phieu', 'phieuHoanTien', 'phieuHoanTienNhom')
            ->where(function ($query) use ($ve, $maDon) {
                $query->where('ma_dat_ve', $maDon)
                    ->orWhere(function ($query) use ($ve) {
                        $query->whereNull('ma_dat_ve')->whereKey($ve->id);
                    });
            })
            ->where('nguon_dat', $ve->nguon_dat)
            ->when(auth('staff')->user()->vai_tro !== 'admin', fn ($q) => $q->whereHas('suatChieu.phongChieu',
                fn ($room) => $room->where('chi_nhanh_id', auth('staff')->user()->chi_nhanh_id)))
            ->orderBy('id')
            ->get();
        $thanhToanOnline = $ve->nguon_dat === 'online'
            ? ThanhToanOnline::whereJsonContains('ve_ids', $ve->id)->latest()->first()
            : null;
        $gheDaDat = $ve->suatChieu->ves()
            ->whereIn('trang_thai', ['cho_thanh_toan', 'da_thanh_toan'])
            ->pluck('ghe_id')
            ->all();
        $ve->load('phieuHoanTien', 'phieuHoanTienNhom');
        $canXemXetHoan = $veList->contains(fn (Ve $item) => in_array(
            ($item->phieuHoanTienNhom ?? $item->phieuHoanTien)?->trang_thai, ['cho_xu_ly', 'dang_xu_ly'], true
        ));

        $lyDoHoan = $veList->mapWithKeys(fn ($ticket) => [$ticket->id => app(HoanTienTaiQuayService::class)->lyDoKhongTheHoan($ticket)]);
        return view('staff.thu_ngan.chi_tiet', compact('ve', 'veList', 'maDon', 'thanhToanOnline', 'gheDaDat', 'canXemXetHoan', 'lyDoHoan'));
    }

    public function xacNhan(Ve $ve)
    {
        $this->kiemTraChiNhanh($ve);

        if ($ve->nguon_dat === 'online') {
            return back()->withErrors(['loi' => 'Đơn online được cập nhật tự động từ cổng thanh toán, thu ngân không xác nhận thủ công.']);
        }

        if ($ve->trang_thai !== 'cho_thanh_toan') {
            return back()->withErrors(['loi' => 'Chỉ xác nhận được vé đang chờ thanh toán.']);
        }

        if ($ve->nguon_dat === 'truc_tiep' && ($lyDo = app(SuatChieuKhaDungService::class)->lyDoKhongTheBanTrucTiep($ve->suatChieu))) {
            return back()->withErrors(['loi' => $lyDo]);
        }

        try {
            DB::transaction(function () use ($ve) {
                // Route-bound models may be stale. Lock the entire order in a stable order,
                // including already-paid rows, before deciding whether any side effect is allowed.
                $current = Ve::findOrFail($ve->id);
                $tickets = Ve::where('nguon_dat', 'truc_tiep')
                    ->when($current->ma_dat_ve,
                        fn ($query) => $query->where('ma_dat_ve', $current->ma_dat_ve),
                        fn ($query) => $query->whereKey($current->id))
                    ->orderBy('id')->lockForUpdate()->get();
                if (! $tickets->contains('id', $current->id) || $tickets->contains(fn ($ticket) => $ticket->trang_thai !== 'cho_thanh_toan')) {
                    throw ValidationException::withMessages(['loi' => 'Đơn đã được xử lý hoặc không còn chờ thanh toán. Không xác nhận lại.']);
                }
                foreach ($tickets as $ticket) {
                    $this->kiemTraChiNhanh($ticket);
                    if ($reason = app(SuatChieuKhaDungService::class)->lyDoKhongTheBanTrucTiep($ticket->suatChieu)) {
                        throw ValidationException::withMessages(['loi' => $reason]);
                    }
                }
                $current = $tickets->firstWhere('id', $current->id);
                $customer = $current->user_id ? User::whereKey($current->user_id)->lockForUpdate()->first() : null;
                if (! $customer && $current->so_dien_thoai_khach) {
                    $customer = User::where('so_dien_thoai', $current->so_dien_thoai_khach)->lockForUpdate()->first();
                }
                $ids = $tickets->pluck('id');
                $updated = Ve::whereIn('id', $ids)->where('trang_thai', 'cho_thanh_toan')->update([
                    'trang_thai' => 'da_thanh_toan', 'bill_trang_thai_thanh_toan' => 'Đã thanh toán',
                    'bill_ngay_giao_dich' => now(), 'thu_boi_id' => auth('staff')->id(), 'thu_luc' => now(),
                    'user_id' => $customer?->id, 'loai_khach' => $customer ? 'khach_hang' : 'truc_tiep',
                    'khach_ten' => $current->khach_ten ?: $customer?->name, 'khach_email' => $customer?->email,
                    'khach_so_dien_thoai' => $customer?->so_dien_thoai,
                    'bill_ten_khach' => $current->khach_ten ?: $customer?->name ?: 'Khách tại quầy',
                    'bill_email' => $customer?->email, 'bill_sdt' => $customer?->so_dien_thoai ?: $current->so_dien_thoai_khach,
                ]);
                if ($updated !== $tickets->count()) {
                    throw ValidationException::withMessages(['loi' => 'Trạng thái đơn đã thay đổi. Vui lòng kiểm tra lại.']);
                }
                $customer?->congChiTieu((int) $tickets->sum('tong_tien'));
                $combos = VeCombo::with('comboDichVu')->whereIn('ve_id', $ids)->get();
                if ($combos->isNotEmpty()) {
                    $orderCode = $current->ma_dat_ve ?: $current->ma_ve;
                    $customerName = $current->khach_ten ?: $customer?->name ?: 'Khách tại quầy';
                    $lines = $combos->map(fn ($line) => $line->comboDichVu->ten_combo.' × '.$line->so_luong)->join("\n");
                    // Database notifications commit/rollback with payment on the same connection.
                    $recipients = NhanVien::where('chi_nhanh_id', $current->suatChieu->phongChieu->chi_nhanh_id)
                        ->where('vai_tro', 'nhan_vien_dich_vu')->where('trang_thai', 'dang_lam')->get();
                    foreach ($recipients as $recipient) {
                        $recipient->notify(new StaffNotification([
                            'loai' => 'combo_can_chuan_bi', 'ma_dat_ve' => $orderCode,
                            'tieu_de' => 'Combo cần chuẩn bị · '.$orderCode,
                            'noi_dung' => $customerName."\n".$lines."\nĐã thanh toán. Kiểm tra và chuẩn bị combo cho khách.",
                            'nguoi_gui' => auth('staff')->user()->ho_ten,
                        ]));
                    }
                }
            }, 3);
        } catch (ValidationException $error) {
            return back()->withErrors($error->errors());
        }

        return redirect()->route('staff.thungan.chitiet', $ve)
            ->with('in_ve_tu_dong', true)
            ->with('thongbao', 'Đã xác nhận thanh toán. Vé hiển thị ngay trong đơn và đã sẵn sàng để in.');
    }

    public function inVe(Ve $ve)
    {
        $this->kiemTraChiNhanh($ve);

        if ($ve->nguon_dat !== 'truc_tiep') {
            abort(404);
        }

        $veList = Ve::with('ghe', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh')
            ->when($ve->ma_dat_ve, fn ($query) => $query->where('ma_dat_ve', $ve->ma_dat_ve), fn ($query) => $query->whereKey($ve->id))
            ->where('nguon_dat', 'truc_tiep')->where('trang_thai', 'da_thanh_toan')
            ->orderBy('id')
            ->get();

        if ($veList->isEmpty()) {
            return redirect()->route('staff.thungan.chitiet', $ve)
                ->withErrors(['loi' => 'Chỉ có thể in vé sau khi toàn bộ đơn đã thanh toán.']);
        }

        return view('staff.thu_ngan.in_ve', compact('veList'));
    }

    public function hoanTien(Request $request, Ve $ve, HoanTienTaiQuayService $service)
    {
        $this->kiemTraChiNhanh($ve);
        $data = $request->validate(['ve_ids' => 'required|array|min:1', 've_ids.*' => 'required|integer|distinct',
            'ly_do' => 'required|string|min:3|max:500', 'da_tra_tien' => 'accepted']);
        $receipt = $service->hoan($ve, array_map('intval', $data['ve_ids']), trim($data['ly_do']));
        return redirect()->route('staff.thungan.chitiet', $ve)->with('thongbao', 'Đã hoàn '.number_format($receipt->so_tien, 0, ',', '.').' đ · Phiếu '.$receipt->ma_phieu.'. QR các vé đã hoàn không còn hiệu lực.');
    }

    public function huy(Ve $ve)
    {
        $this->kiemTraChiNhanh($ve);

        if ($ve->nguon_dat === 'online') {
            return back()->withErrors(['loi' => 'Không thể hủy đơn online tại quầy thu ngân.']);
        }

        if ($ve->trang_thai !== 'cho_thanh_toan') {
            return back()->withErrors(['loi' => 'Chỉ hủy được vé đang chờ thanh toán.']);
        }

        $maDon = $ve->ma_dat_ve ?: $ve->ma_ve;
        Ve::where('nguon_dat', 'truc_tiep')
            ->where('trang_thai', 'cho_thanh_toan')
            ->where(function ($query) use ($ve, $maDon) {
                $query->where('ma_dat_ve', $maDon)
                    ->orWhere(function ($query) use ($ve) {
                        $query->whereNull('ma_dat_ve')->whereKey($ve->id);
                    });
            })
            ->update(['trang_thai' => 'da_huy', 'huy_luc' => now()]);

        return redirect()->route('staff.thungan.index', ['tab' => 'hoan_tat'])
            ->with('thongbao', 'Đã hủy toàn bộ đơn hàng chờ thanh toán.');
    }

    private function kiemTraChiNhanh(Ve $ve): void
    {
        $nhanVien = auth('staff')->user();

        if ($nhanVien->vai_tro === 'admin') {
            return;
        }

        if (! $nhanVien->chi_nhanh_id) {
            abort(403, 'Tài khoản chưa được phân công chi nhánh.');
        }

        $ve->loadMissing('suatChieu.phongChieu');

        if ((int) $ve->suatChieu->phongChieu->chi_nhanh_id !== (int) $nhanVien->chi_nhanh_id) {
            abort(403, 'Ban khong duoc xu ly ve ngoai chi nhanh cua minh.');
        }
    }
}
