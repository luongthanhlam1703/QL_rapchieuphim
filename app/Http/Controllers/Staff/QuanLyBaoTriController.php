<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BaoTri;
use App\Models\SuatChieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuanLyBaoTriController extends Controller
{
    private array $tabs = [
        'dang_mo' => ['label' => 'Tất cả sự cố mở', 'trang_thai' => ['moi', 'dang_xu_ly', 'da_sua']],
        'cho_xac_nhan' => ['label' => 'Chờ xác nhận', 'trang_thai' => ['moi']],
        'dang_xu_ly' => ['label' => 'Đang xử lý', 'trang_thai' => ['dang_xu_ly']],
        'cho_mo_lai' => ['label' => 'Chờ mở lại', 'trang_thai' => ['da_sua']],
        'lich_su' => ['label' => 'Lịch sử', 'trang_thai' => ['hoan_tat', 'tu_choi']],
    ];

    public function danhSach(Request $request)
    {
        $chiNhanhId = $this->chiNhanhDangQuanLy();
        $tab = array_key_exists($request->query('tab'), $this->tabs) ? $request->query('tab') : 'cho_xac_nhan';
        $trangThais = $this->tabs[$tab]['trang_thai'];

        $baoLois = BaoTri::with('phongChieu', 'ghe', 'nhanVienBao', 'nhanVienXuLy', 'quanLyXacNhan', 'quanLyMoLai')
            ->whereHas('phongChieu', fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
            ->whereIn('trang_thai', $trangThais)
            ->latest('thoi_gian_bao')
            ->paginate(20)
            ->withQueryString();

        $suatSapToiTheoBaoTri = collect();
        if ($tab === 'cho_xac_nhan') {
            $suatSapToiTheoBaoTri = $baoLois->getCollection()
                ->mapWithKeys(fn (BaoTri $baoTri) => [$baoTri->id => $this->suatSapToiCuaPhong($baoTri->phong_chieu_id)]);
        }

        $demTheoTab = collect($this->tabs)->mapWithKeys(function ($tabInfo, $key) use ($chiNhanhId) {
            return [$key => BaoTri::whereHas('phongChieu', fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
                ->whereIn('trang_thai', $tabInfo['trang_thai'])
                ->count()];
        });

        $tabs = $this->tabs;

        return view('staff.phong_su_co.danh_sach', compact('baoLois', 'tabs', 'tab', 'demTheoTab', 'suatSapToiTheoBaoTri'));
    }

    public function xacNhanTamDung(BaoTri $baoTri)
    {
        $this->kiemTraChiNhanh($baoTri);
        $quanLyId = auth('staff')->id();

        $thanhCong = DB::transaction(function () use ($baoTri, $quanLyId) {
            $soDong = BaoTri::whereKey($baoTri->id)
                ->where('trang_thai', 'moi')
                ->update([
                    'trang_thai' => 'dang_xu_ly',
                    'quan_ly_xac_nhan_id' => $quanLyId,
                    'xac_nhan_tam_dung_luc' => now(),
                    'updated_at' => now(),
                ]);

            if (! $soDong) {
                return false;
            }

            $baoTri->phongChieu()->update(['trang_thai' => 'bao_tri']);

            return true;
        });

        if (! $thanhCong) {
            return back()->withErrors(['loi' => 'Báo lỗi này đã được xử lý trước đó.']);
        }

        return back()->with('thongbao', 'Đã xác nhận tạm dừng phòng để xử lý sự cố.');
    }

    public function tuChoi(Request $request, BaoTri $baoTri)
    {
        $this->kiemTraChiNhanh($baoTri);
        $data = $request->validate([
            'ly_do' => ['required', 'string', 'max:500'],
        ]);

        $soDong = BaoTri::whereKey($baoTri->id)
            ->where('trang_thai', 'moi')
            ->update([
                'trang_thai' => 'tu_choi',
                'quan_ly_xac_nhan_id' => auth('staff')->id(),
                'ly_do_tu_choi' => $data['ly_do'],
                'updated_at' => now(),
            ]);

        if (! $soDong) {
            return back()->withErrors(['loi' => 'Báo lỗi này đã được xử lý trước đó.']);
        }

        return back()->with('thongbao', 'Đã từ chối báo lỗi.');
    }

    public function xacNhanMoLai(BaoTri $baoTri)
    {
        $this->kiemTraChiNhanh($baoTri);
        $quanLyId = auth('staff')->id();

        $ketQua = DB::transaction(function () use ($baoTri, $quanLyId) {
            $soDong = BaoTri::whereKey($baoTri->id)
                ->where('trang_thai', 'da_sua')
                ->update([
                    'trang_thai' => 'hoan_tat',
                    'quan_ly_mo_lai_id' => $quanLyId,
                    'mo_lai_luc' => now(),
                    'updated_at' => now(),
                ]);

            if (! $soDong) {
                return 'da_xu_ly';
            }

            $conBaoLoiKhac = BaoTri::where('phong_chieu_id', $baoTri->phong_chieu_id)
                ->where('id', '!=', $baoTri->id)
                ->whereIn('trang_thai', ['dang_xu_ly', 'da_sua'])
                ->exists();

            if ($conBaoLoiKhac) {
                return 'con_loi';
            }

            $baoTri->phongChieu()->update(['trang_thai' => 'hoat_dong']);

            return 'mo_lai';
        });

        if ($ketQua === 'da_xu_ly') {
            return back()->withErrors(['loi' => 'Báo lỗi này đã được xử lý trước đó.']);
        }

        if ($ketQua === 'con_loi') {
            return back()->with('thongbao', 'Phòng vẫn tạm dừng vì còn báo lỗi khác chưa xử lý xong.');
        }

        return back()->with('thongbao', 'Đã xác nhận mở lại phòng.');
    }

    private function suatSapToiCuaPhong(int $phongChieuId)
    {
        $homNay = now()->toDateString();
        $gioHienTai = now()->format('H:i:s');

        return SuatChieu::with('phim')
            ->withCount(['ves as ve_da_thanh_toan' => fn ($query) => $query->where('trang_thai', 'da_thanh_toan')])
            ->where('phong_chieu_id', $phongChieuId)
            ->where(function ($query) use ($homNay, $gioHienTai) {
                $query->whereDate('ngay_chieu', '>', $homNay)
                    ->orWhere(function ($q) use ($homNay, $gioHienTai) {
                        $q->whereDate('ngay_chieu', $homNay)
                            ->where('gio_ket_thuc', '>=', $gioHienTai);
                    });
            })
            ->orderBy('ngay_chieu')
            ->orderBy('gio_bat_dau')
            ->limit(8)
            ->get();
    }

    private function kiemTraChiNhanh(BaoTri $baoTri): void
    {
        if ((int) $baoTri->phongChieu->chi_nhanh_id !== $this->chiNhanhDangQuanLy()) {
            abort(403, 'Bạn không được thao tác báo lỗi của chi nhánh khác.');
        }
    }

    private function chiNhanhDangQuanLy(): int
    {
        $chiNhanhId = auth('staff')->user()->chi_nhanh_id;
        abort_if(! $chiNhanhId, 403, 'Tài khoản chưa được phân công chi nhánh.');

        return (int) $chiNhanhId;
    }
}
