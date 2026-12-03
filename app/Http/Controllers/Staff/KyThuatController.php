<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BaoTri;
use App\Models\DatBaoPhong;
use App\Models\Ghe;
use App\Models\NhanVien;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Notifications\StaffNotification;
use App\Services\ThongKeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KyThuatController extends Controller
{
    public function index(Request $request, ThongKeService $thongKeService)
    {
        $chiNhanhId = $this->chiNhanhNhanVien();
        $duLieuThongKe = $request->validate(['ngay_thong_ke' => 'nullable|date_format:Y-m-d']);
        $ngayThongKe = $duLieuThongKe['ngay_thong_ke'] ?? now()->toDateString();
        $thongKeCaNhan = $chiNhanhId
            ? $thongKeService->thongKeKyThuat(auth('staff')->id(), $chiNhanhId, $ngayThongKe, $ngayThongKe)
            : null;
        $trangThai = $request->query('trang_thai', 'dang_mo');
        $tuKhoa = $request->query('q');

        $baoTris = BaoTri::with('phongChieu.chiNhanh', 'ghe', 'nhanVienBao', 'nhanVienXuLy')
            ->when($chiNhanhId, function ($query) use ($chiNhanhId) {
                $query->whereHas('phongChieu', fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId));
            })
            ->when($trangThai === 'dang_mo', fn ($query) => $query->whereIn('trang_thai', ['moi', 'dang_xu_ly', 'da_sua']))
            ->when($trangThai !== 'dang_mo' && $trangThai !== 'tat_ca', fn ($query) => $query->where('trang_thai', $trangThai))
            ->when($tuKhoa, function ($query) use ($tuKhoa) {
                $query->where(function ($q) use ($tuKhoa) {
                    $q->where('tieu_de', 'like', "%{$tuKhoa}%")
                        ->orWhere('mo_ta', 'like', "%{$tuKhoa}%")
                        ->orWhereHas('phongChieu', fn ($phong) => $phong->where('ten_phong', 'like', "%{$tuKhoa}%"))
                        ->orWhereHas('ghe', fn ($ghe) => $ghe->where('ky_hieu_ghe', 'like', "%{$tuKhoa}%"));
                });
            })
            ->orderByRaw("CASE WHEN trang_thai = 'dang_xu_ly' THEN 0 WHEN trang_thai = 'moi' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $phongs = $baoTris->pluck('phong_chieu_id')->unique();
        $homNay = now()->toDateString();
        $ngayMai = now()->addDay()->toDateString();
        $suatSapToi = SuatChieu::with('phim')->whereIn('phong_chieu_id', $phongs)->whereBetween('ngay_chieu', [$homNay, $ngayMai])
            ->where(fn ($q) => $q->where('ngay_chieu', '>', $homNay)->orWhere('gio_ket_thuc', '>', now()->format('H:i:s')))
            ->orderBy('ngay_chieu')->orderBy('gio_bat_dau')->get()->groupBy('phong_chieu_id');
        $doanSapToi = DatBaoPhong::giuPhong()->whereIn('phong_chieu_id', $phongs)->where('ket_thuc', '>', now())
            ->where('bat_dau', '<', now()->addDay())->orderBy('bat_dau')->get()->groupBy('phong_chieu_id');

        return view('staff.ky_thuat.danh_sach', compact('baoTris', 'trangThai', 'tuKhoa', 'ngayThongKe', 'thongKeCaNhan', 'suatSapToi', 'doanSapToi'));
    }

    public function tao()
    {
        $chiNhanhId = $this->chiNhanhNhanVien();
        $phongChieus = PhongChieu::with('chiNhanh')
            ->when($chiNhanhId, fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
            ->orderBy('ten_phong')
            ->get();
        $ghes = Ghe::with('phongChieu')
            ->when($chiNhanhId, function ($query) use ($chiNhanhId): void {
                $query->whereHas('phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $chiNhanhId));
            })
            ->orderBy('ky_hieu_ghe')
            ->get();

        return view('staff.ky_thuat.tao', compact('phongChieus', 'ghes'));
    }

    public function luu(Request $request)
    {
        $this->chiNhanhNhanVien();

        $data = $request->validate([
            'phong_chieu_id' => 'required|exists:phong_chieu,id',
            'ghe_id' => 'nullable|exists:ghe,id',
            'tieu_de' => 'required|string|max:255',
            'mo_ta' => 'nullable|string',
            'muc_do' => 'required|in:nhe,vua,nang',
        ]);

        $phongChieu = PhongChieu::findOrFail($data['phong_chieu_id']);
        $this->kiemTraChiNhanh($phongChieu);

        if (! empty($data['ghe_id'])) {
            $ghe = Ghe::findOrFail($data['ghe_id']);
            if ((int) $ghe->phong_chieu_id !== (int) $phongChieu->id) {
                return back()->withInput()->withErrors(['loi' => 'Ghế không thuộc phòng chiếu đã chọn.']);
            }
        }

        DB::transaction(function () use ($data) {
            $baoTri = BaoTri::create([
                ...$data,
                'nhan_vien_bao_id' => auth('staff')->id(),
                'trang_thai' => 'moi',
                'thoi_gian_bao' => now(),
            ]);
            $this->thongBaoQuanLy($baoTri, 'Báo lỗi phòng mới');
        });

        return redirect()->route('staff.ky_thuat')->with('thongbao', 'Đã gửi báo lỗi, chờ Quản lý xác nhận.');
    }

    public function capNhatTrangThai(Request $request, BaoTri $baoTri)
    {
        $this->chiNhanhNhanVien();
        $this->kiemTraChiNhanh($baoTri->phongChieu);

        $data = $request->validate([
            'trang_thai' => 'required|in:nhan_sua,da_sua',
            'ghi_chu_sua' => 'nullable|string|max:2000',
        ]);

        $soDong = DB::transaction(function () use ($baoTri, $data) {
            $muc = BaoTri::whereKey($baoTri->id)->lockForUpdate()->firstOrFail();
            if ($muc->trang_thai !== 'dang_xu_ly') {
                return false;
            }
            $actor = auth('staff')->id();
            if ($data['trang_thai'] === 'nhan_sua') {
                if ($muc->nhan_vien_xu_ly_id) {
                    return false;
                }
                $muc->update(['nhan_vien_xu_ly_id' => $actor, 'nhan_sua_luc' => now()]);

                return true;
            }
            if ($muc->nhan_vien_xu_ly_id && (int) $muc->nhan_vien_xu_ly_id !== (int) $actor) {
                return false;
            }
            if ($muc->nhan_sua_luc && blank($data['ghi_chu_sua'] ?? null)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['ghi_chu_sua' => 'Nhập kết quả sửa để quản lý kiểm tra.']);
            }
            $muc->update(['trang_thai' => 'da_sua', 'nhan_vien_xu_ly_id' => $actor, 'thoi_gian_hoan_tat' => now(),
                'ghi_chu_sua' => $data['ghi_chu_sua'] ?? null]);
            $this->thongBaoQuanLy($muc, 'Phòng đã sửa xong, chờ mở lại');

            return true;
        });

        if (! $soDong) {
            return back()->withErrors(['loi' => 'Báo lỗi này không ở trạng thái đang xử lý hoặc đã được cập nhật trước đó.']);
        }

        return back()->with('thongbao', $data['trang_thai'] === 'nhan_sua'
            ? 'Đã nhận sửa sự cố.' : 'Đã báo sửa xong, chờ Quản lý xác nhận mở lại phòng.');
    }

    private function thongBaoQuanLy(BaoTri $baoTri, string $tieuDe): void
    {
        $mucDo = ['nhe' => 'Nhẹ', 'vua' => 'Vừa', 'nang' => 'Nặng'];
        foreach (NhanVien::where('chi_nhanh_id', $baoTri->phongChieu->chi_nhanh_id)
            ->where('vai_tro', 'quan_ly')->where('trang_thai', 'dang_lam')->get() as $quanLy) {
            $quanLy->notify(new StaffNotification([
                'loai' => 'su_co', 'tieu_de' => $tieuDe,
                'noi_dung' => 'Phòng '.$baoTri->phongChieu->ten_phong.' · Mức độ: '.($mucDo[$baoTri->muc_do] ?? $baoTri->muc_do)
                    .' · Người báo: '.($baoTri->nhanVienBao?->ho_ten ?? 'Không còn tài khoản')
                    .' · Người cập nhật: '.auth('staff')->user()->ho_ten.'.',
                'nguoi_gui' => auth('staff')->user()->ho_ten,
            ]));
        }
    }

    private function chiNhanhNhanVien(): ?int
    {
        $nhanVien = auth('staff')->user();

        if ($nhanVien->vai_tro === 'admin') {
            return null;
        }

        if (! $nhanVien->chi_nhanh_id) {
            abort(403, 'Tài khoản chưa được phân công chi nhánh.');
        }

        return (int) $nhanVien->chi_nhanh_id;
    }

    private function kiemTraChiNhanh(PhongChieu $phongChieu): void
    {
        $chiNhanhId = $this->chiNhanhNhanVien();

        if (! $chiNhanhId) {
            return;
        }

        if ((int) $phongChieu->chi_nhanh_id !== $chiNhanhId) {
            abort(403, 'Bạn không được thao tác phòng ngoài chi nhánh của mình.');
        }
    }
}
