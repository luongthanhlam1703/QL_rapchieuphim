<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BaoTri;
use App\Models\Ghe;
use App\Models\PhongChieu;
use App\Services\ThongKeService;
use Illuminate\Http\Request;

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
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('staff.ky_thuat.danh_sach', compact('baoTris', 'trangThai', 'tuKhoa', 'ngayThongKe', 'thongKeCaNhan'));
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

        BaoTri::create([
            ...$data,
            'nhan_vien_bao_id' => auth('staff')->id(),
            'trang_thai' => 'moi',
            'thoi_gian_bao' => now(),
        ]);

        return redirect()->route('staff.ky_thuat')->with('thongbao', 'Đã gửi báo lỗi, chờ Quản lý xác nhận.');
    }

    public function capNhatTrangThai(Request $request, BaoTri $baoTri)
    {
        $this->chiNhanhNhanVien();
        $this->kiemTraChiNhanh($baoTri->phongChieu);

        $request->validate([
            'trang_thai' => 'required|in:da_sua',
        ]);

        $soDong = BaoTri::whereKey($baoTri->id)
            ->where('trang_thai', 'dang_xu_ly')
            ->update([
                'trang_thai' => 'da_sua',
                'nhan_vien_xu_ly_id' => auth('staff')->id(),
                'thoi_gian_hoan_tat' => now(),
                'updated_at' => now(),
            ]);

        if (! $soDong) {
            return back()->withErrors(['loi' => 'Báo lỗi này không ở trạng thái đang xử lý hoặc đã được cập nhật trước đó.']);
        }

        return back()->with('thongbao', 'Đã báo sửa xong, chờ Quản lý xác nhận mở lại phòng.');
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
