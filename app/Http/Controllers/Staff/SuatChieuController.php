<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\DatBaoPhong;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Services\SuatChieuService;
use Illuminate\Http\Request;

class SuatChieuController extends Controller
{
    public function index(Request $request)
    {
        $chiNhanhId = $this->chiNhanhDangQuanLy();
        $data = $request->validate(['ngay_chieu' => 'nullable|date_format:Y-m-d', 'phong_chieu_id' => 'nullable|integer|min:1']);
        if (! empty($data['phong_chieu_id'])) {
            $this->kiemTraPhong((int) $data['phong_chieu_id'], $chiNhanhId);
        }
        $ngayChieu = $data['ngay_chieu'] ?? now()->toDateString();
        $phongChieus = PhongChieu::where('chi_nhanh_id', $chiNhanhId)->orderBy('ten_phong')->get();
        $suatChieus = SuatChieu::with(['phim', 'phongChieu'])
            ->whereHas('phongChieu', fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId))
            ->whereDate('ngay_chieu', $ngayChieu)
            ->when($data['phong_chieu_id'] ?? null, fn ($q, $id) => $q->where('phong_chieu_id', $id))
            ->orderBy('gio_bat_dau')->orderBy('id')->paginate(20)->withQueryString();

        $lichBaoPhong = DatBaoPhong::giuPhong()->with('phongChieu')->where('chi_nhanh_id', $chiNhanhId)
            ->whereDate('bat_dau', $ngayChieu)
            ->when($data['phong_chieu_id'] ?? null, fn ($q, $id) => $q->where('phong_chieu_id', $id))
            ->orderBy('bat_dau')->get();

        return view('staff.suat_chieu.index', compact('suatChieus', 'phongChieus', 'ngayChieu', 'lichBaoPhong'));
    }

    public function themMoi(Request $request)
    {
        $chiNhanhId = $this->chiNhanhDangQuanLy();
        $data = $request->validate(['ngay_chieu' => 'nullable|date_format:Y-m-d', 'phong_chieu_id' => 'nullable|integer|min:1']);
        if (! empty($data['phong_chieu_id'])) {
            $this->kiemTraPhong((int) $data['phong_chieu_id'], $chiNhanhId);
        }

        return view('staff.suat_chieu.form', [
            'chiNhanh' => auth('staff')->user()->chiNhanh,
            'phongChieus' => PhongChieu::where('chi_nhanh_id', $chiNhanhId)->where('trang_thai', 'hoat_dong')->orderBy('ten_phong')->get(),
            'phims' => Phim::whereIn('trang_thai', SuatChieuService::TRANG_THAI_PHIM_CHO_PHEP)->orderBy('ten_phim')->get(),
            'ngayChieu' => $data['ngay_chieu'] ?? now()->toDateString(),
            'phongChieuId' => $data['phong_chieu_id'] ?? null,
            'dinhDangs' => SuatChieuService::DINH_DANG,
            'ngonNguHienThis' => SuatChieuService::NGON_NGU_HIEN_THI,
        ]);
    }

    public function luu(Request $request, SuatChieuService $service)
    {
        $chiNhanhId = $this->chiNhanhDangQuanLy();
        $data = $request->validate([
            'phong_chieu_id' => 'required|integer|min:1',
            'so_do_ghe' => 'prohibited', 'phongs_json' => 'prohibited', 'suc_chua' => 'prohibited',
        ]);
        $this->kiemTraPhong((int) $data['phong_chieu_id'], $chiNhanhId);
        $suatChieu = $service->tao($request, $chiNhanhId);

        return redirect()->route('staff.quanly.suatchieu.index', ['ngay_chieu' => $suatChieu->ngay_chieu])
            ->with('thongbao', 'Đã thêm suất chiếu trong chi nhánh của bạn.');
    }

    private function kiemTraPhong(int $phongChieuId, int $chiNhanhId): void
    {
        $phong = PhongChieu::findOrFail($phongChieuId);
        abort_unless((int) $phong->chi_nhanh_id === $chiNhanhId, 403, 'Bạn chỉ được xem và thêm suất chiếu trong chi nhánh của mình.');
    }

    private function chiNhanhDangQuanLy(): int
    {
        $quanLy = auth('staff')->user();
        abort_unless($quanLy->vai_tro === 'quan_ly' && $quanLy->chi_nhanh_id && $quanLy->chiNhanh()->exists(), 403);

        return (int) $quanLy->chi_nhanh_id;
    }
}
