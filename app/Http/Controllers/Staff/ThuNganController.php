<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ThanhToanOnline;
use App\Models\User;
use App\Models\Ve;
use App\Models\VeGiamGia;
use App\Services\SuatChieuKhaDungService;
use App\Services\ThongKeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ThuNganController extends Controller
{
    public function index(Request $request, ThongKeService $thongKeService)
    {
        $duLieuThongKe = $request->validate(['ngay_thong_ke' => 'nullable|date_format:Y-m-d']);
        $tuKhoa = trim((string) $request->query('q', ''));
        $tab = in_array($request->query('tab'), ['hoan_tat', 'can_hoan_tien'], true)
            ? $request->query('tab')
            : 'cho_xu_ly';
        $ngayThongKe = $duLieuThongKe['ngay_thong_ke'] ?? now()->toDateString();

        $nhanVien = auth('staff')->user();
        $thongKeCaNhan = $nhanVien->vai_tro !== 'admin' && $nhanVien->chi_nhanh_id
            ? $thongKeService->thongKeThuNgan($nhanVien->id, $nhanVien->chi_nhanh_id, $ngayThongKe, $ngayThongKe)
            : null;
        $taiChiNhanh = fn () => Ve::query()->when($nhanVien->vai_tro !== 'admin', function ($query) use ($nhanVien) {
            $query->whereHas('suatChieu.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $nhanVien->chi_nhanh_id));
        });
        $soDonChoXuLy = $taiChiNhanh()
            ->where('nguon_dat', 'truc_tiep')
            ->where('trang_thai', 'cho_thanh_toan')
            ->count(DB::raw('DISTINCT COALESCE(ma_dat_ve, ma_ve)'));
        $soVeCanXemXetHoan = $taiChiNhanh()
            ->where('nguon_dat', 'online')
            ->where('trang_thai', 'da_huy')
            ->whereNotNull('bill_ngay_giao_dich')
            ->count();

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
        } elseif ($tab === 'can_hoan_tien') {
            $query->where('nguon_dat', 'online')
                ->where('trang_thai', 'da_huy')
                ->whereNotNull('bill_ngay_giao_dich');
        } else {
            $query->whereIn('trang_thai', ['da_thanh_toan', 'da_huy']);
        }

        if ($tab === 'can_hoan_tien') {
            $veList = $query->with('user', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe')
                ->orderByDesc('huy_luc')->orderByDesc('id')->paginate(15)->withQueryString();
        } else {
            $daiDienDonHang = (clone $query)
                ->selectRaw('MIN(id)')
                ->groupByRaw('COALESCE(ma_dat_ve, ma_ve)');

            $veList = Ve::with('user', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe', 'veCombos.comboDichVu')
                ->whereIn('id', $daiDienDonHang)
                ->latest()
                ->paginate(15)
                ->withQueryString();
        }

        return view('staff.thu_ngan.danh_sach', compact('veList', 'tuKhoa', 'tab', 'soDonChoXuLy', 'soVeCanXemXetHoan', 'ngayThongKe', 'thongKeCaNhan'));
    }

    public function chiTiet(Ve $ve)
    {
        $ve->load('user', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'suatChieu.phongChieu.ghes');
        $this->kiemTraChiNhanh($ve);
        $maDon = $ve->ma_dat_ve ?: $ve->ma_ve;
        $veList = Ve::with('ghe', 'veCombos.comboDichVu')
            ->where(function ($query) use ($ve, $maDon) {
                $query->where('ma_dat_ve', $maDon)
                    ->orWhere(function ($query) use ($ve) {
                        $query->whereNull('ma_dat_ve')->whereKey($ve->id);
                    });
            })
            ->where('nguon_dat', $ve->nguon_dat)
            ->orderBy('id')
            ->get();
        $thanhToanOnline = $ve->nguon_dat === 'online'
            ? ThanhToanOnline::whereJsonContains('ve_ids', $ve->id)->latest()->first()
            : null;
        $gheDaDat = $ve->suatChieu->ves()
            ->whereIn('trang_thai', ['cho_thanh_toan', 'da_thanh_toan'])
            ->pluck('ghe_id')
            ->all();
        $canXemXetHoan = $veList->contains(fn (Ve $item) => $item->nguon_dat === 'online'
            && $item->trang_thai === 'da_huy' && $item->bill_ngay_giao_dich);

        return view('staff.thu_ngan.chi_tiet', compact('ve', 'veList', 'maDon', 'thanhToanOnline', 'gheDaDat', 'canXemXetHoan'));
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

        DB::transaction(function () use ($ve) {
            $thanhToan = null;

            if ($ve->nguon_dat === 'online') {
                $thanhToan = ThanhToanOnline::whereJsonContains('ve_ids', $ve->id)
                    ->lockForUpdate()
                    ->first();
                $veIds = $thanhToan
                    ? Ve::whereIn('id', $thanhToan->ve_ids)->where('trang_thai', 'cho_thanh_toan')->lockForUpdate()->pluck('id')
                    : collect([$ve->id]);
            } else {
                $veIds = Ve::where('ma_dat_ve', $ve->ma_dat_ve ?: $ve->ma_ve)
                    ->where('nguon_dat', 'truc_tiep')
                    ->where('trang_thai', 'cho_thanh_toan')
                    ->lockForUpdate()
                    ->pluck('id');
            }

            if ($veIds->isEmpty()) {
                $veIds = collect([$ve->id]);
            }

            $khachHang = $ve->user_id ? User::whereKey($ve->user_id)->lockForUpdate()->first() : null;

            if ($ve->nguon_dat === 'truc_tiep' && ! $khachHang && $ve->so_dien_thoai_khach) {
                $khachHang = User::where('so_dien_thoai', $ve->so_dien_thoai_khach)->lockForUpdate()->first();

                if ($khachHang) {
                    $ve->update(['user_id' => $khachHang->id]);
                }
            }

            $duLieuCapNhat = [
                'trang_thai' => 'da_thanh_toan',
                'bill_trang_thai_thanh_toan' => 'Đã thanh toán',
                'bill_ngay_giao_dich' => now(),
                'thu_boi_id' => auth('staff')->id(),
                'thu_luc' => now(),
            ];

            if ($ve->nguon_dat === 'truc_tiep') {
                $duLieuCapNhat += [
                    'user_id' => $khachHang?->id,
                    'loai_khach' => $khachHang ? 'khach_hang' : 'truc_tiep',
                    'khach_ten' => $khachHang?->name,
                    'khach_email' => $khachHang?->email,
                    'khach_so_dien_thoai' => $khachHang?->so_dien_thoai,
                    'bill_ten_khach' => $khachHang?->name ?: 'Khách tại quầy',
                    'bill_email' => $khachHang?->email,
                    'bill_sdt' => $khachHang?->so_dien_thoai ?: $ve->so_dien_thoai_khach,
                ];
            }

            Ve::whereIn('id', $veIds)->update($duLieuCapNhat);

            if ($khachHang) {
                $tongTien = $thanhToan
                    ? (int) $thanhToan->tong_tien
                    : (int) Ve::whereIn('id', $veIds)->sum('tong_tien');
                $khachHang->congChiTieu($tongTien);
            }

            if ($thanhToan && $thanhToan->trang_thai !== 'thanh_cong') {
                if ($thanhToan->ma_giam_gia) {
                    VeGiamGia::where('ma_giam_gia', $thanhToan->ma_giam_gia)->increment('so_luong_da_dung');
                }

                $thanhToan->update([
                    'trang_thai' => 'thanh_cong',
                    'thanh_toan_luc' => now(),
                ]);
            }
        });

        return redirect()->route('staff.thungan.inve', ['ve' => $ve, 'auto' => 1])
            ->with('thongbao', 'Đã xác nhận thanh toán. Vé đã sẵn sàng để in.');
    }

    public function inVe(Ve $ve)
    {
        $this->kiemTraChiNhanh($ve);

        if ($ve->nguon_dat !== 'truc_tiep') {
            abort(404);
        }

        $veList = Ve::with('ghe', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh')
            ->where('ma_dat_ve', $ve->ma_dat_ve ?: $ve->ma_ve)
            ->where('nguon_dat', 'truc_tiep')
            ->orderBy('id')
            ->get();

        if ($veList->isEmpty() || $veList->contains(fn (Ve $item) => $item->trang_thai !== 'da_thanh_toan')) {
            return redirect()->route('staff.thungan.chitiet', $ve)
                ->withErrors(['loi' => 'Chỉ có thể in vé sau khi toàn bộ đơn đã thanh toán.']);
        }

        return view('staff.thu_ngan.in_ve', compact('veList'));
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
