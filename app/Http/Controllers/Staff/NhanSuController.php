<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Models\YeuCauCa;
use Illuminate\Http\Request;

class NhanSuController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['ngay' => 'nullable|date_format:Y-m-d']);
        $ngay = $data['ngay'] ?? now()->toDateString();
        $branch = auth('staff')->user()->chi_nhanh_id;
        $query = PhanCa::with('nhanVien')->where('chi_nhanh_id', $branch)->whereDate('ngay_lam', $ngay)->orderBy('gio_bat_dau');
        $cas = (clone $query)->get();
        $tongHop = [
            'nhan_vien' => NhanVien::where('chi_nhanh_id', $branch)->where('trang_thai', 'dang_lam')->whereIn('vai_tro', ['thu_ngan', 'nhan_vien_ban_ve', 'nhan_vien_dich_vu', 'nhan_vien_soat_ve', 'ky_thuat_vien'])->count(),
            'dang_lam' => $cas->filter(fn ($ca) => $ca->tinhTrang() === 'Đang làm việc')->count(),
            'chua_vao' => $cas->filter(fn ($ca) => in_array($ca->tinhTrang(), ['Chưa bắt đầu', 'Không ghi nhận vào ca']))->count(),
            'cho_duyet' => YeuCauCa::where('chi_nhanh_id', $branch)->where('trang_thai', 'cho_duyet')->count(),
        ];
        $phanCas = $query->paginate(20)->withQueryString();

        return view('staff.nhan_su.index', compact('phanCas', 'tongHop', 'ngay'));
    }
}
