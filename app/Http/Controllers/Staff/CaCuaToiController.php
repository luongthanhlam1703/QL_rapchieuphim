<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Models\Ve;
use App\Models\YeuCauCa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CaCuaToiController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['tu_ngay' => 'nullable|date_format:Y-m-d', 'den_ngay' => 'nullable|date_format:Y-m-d|after_or_equal:tu_ngay']);
        $tuNgay = $request->query('tu_ngay', now()->startOfWeek()->toDateString());
        $denNgay = $request->query('den_ngay', now()->endOfWeek()->toDateString());

        $phanCas = PhanCa::with('chiNhanh')
            ->where('nhan_vien_id', auth('staff')->id())
            ->where('chi_nhanh_id', auth('staff')->user()->chi_nhanh_id)
            ->whereDate('ngay_lam', '>=', $tuNgay)
            ->whereDate('ngay_lam', '<=', $denNgay)
            ->orderBy('ngay_lam')
            ->orderBy('gio_bat_dau')
            ->get();

        $donChoThanhToan = null;
        $nhanVien = auth('staff')->user();

        if ($nhanVien->vai_tro === 'thu_ngan') {
            $donChoThanhToan = $nhanVien->chi_nhanh_id
                ? Ve::query()
                    ->where('nguon_dat', 'truc_tiep')
                    ->where('trang_thai', 'cho_thanh_toan')
                    ->whereHas(
                        'suatChieu.phongChieu',
                        fn ($phong) => $phong->where('chi_nhanh_id', $nhanVien->chi_nhanh_id)
                    )
                    ->selectRaw('COUNT(DISTINCT COALESCE(ma_dat_ve, ma_ve)) AS so_don')
                    ->value('so_don')
                : 0;
        }

        $yeuCaus = YeuCauCa::with('nhanVienThay')->where('nhan_vien_id', $nhanVien->id)->latest()->paginate(10)->withQueryString();
        $nguoiThays = NhanVien::where('chi_nhanh_id', $nhanVien->chi_nhanh_id)->where('vai_tro', $nhanVien->vai_tro)->where('trang_thai', 'dang_lam')->whereKeyNot($nhanVien->id)->orderBy('ho_ten')->get();
        $caChuaKetThuc = PhanCa::where('nhan_vien_id', $nhanVien->id)->where('chi_nhanh_id', $nhanVien->chi_nhanh_id)->whereNotNull('bat_dau_thuc_te')->whereNull('ket_thuc_thuc_te')->get();

        $data = compact('phanCas', 'tuNgay', 'denNgay', 'donChoThanhToan', 'yeuCaus', 'nguoiThays', 'caChuaKetThuc');
        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('staff.ca_cua_toi._content', $data)->render(),
                'shift_status' => view('staff.partials.shift-status')->render(),
                'on_shift' => $nhanVien->dangTrongCa(),
            ]);
        }

        return view('staff.ca_cua_toi.index', $data);
    }

    public function ghiNhan(Request $request, PhanCa $phanCa)
    {
        $staff = auth('staff')->user();
        abort_unless($staff->canPhanCa() && (int) $phanCa->nhan_vien_id === (int) $staff->id && (int) $phanCa->chi_nhanh_id === (int) $staff->chi_nhanh_id, 403);
        $data = $request->validate(['thao_tac' => 'required|in:bat_dau,ket_thuc']);
        DB::transaction(function () use ($phanCa, $staff, $data) {
            $ca = PhanCa::lockForUpdate()->findOrFail($phanCa->id);
            abort_unless((int) $ca->nhan_vien_id === (int) $staff->id && (int) $ca->chi_nhanh_id === (int) $staff->chi_nhanh_id, 403);
            if ($data['thao_tac'] === 'bat_dau') {
                if (! $ca->trongKhungGio() || $ca->bat_dau_thuc_te || $ca->ket_thuc_thuc_te) {
                    throw ValidationException::withMessages(['ca_lam' => 'Chỉ bắt đầu một lần trong khung giờ ca đi làm được phân công.']);
                }
                $ca->update(['bat_dau_thuc_te' => now()]);
            } else {
                if (! $ca->bat_dau_thuc_te || $ca->ket_thuc_thuc_te) {
                    throw ValidationException::withMessages(['ca_lam' => 'Ca chưa bắt đầu hoặc đã kết thúc.']);
                }
                $ca->update(['ket_thuc_thuc_te' => now()]);
            }
        });

        $message = $data['thao_tac'] === 'bat_dau' ? 'Đã ghi nhận bắt đầu ca.' : 'Đã ghi nhận kết thúc ca.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('thongbao', $message);
    }
}
