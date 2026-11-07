<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChiNhanh;
use App\Services\ThongKeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ThongKeController extends Controller
{
    public function index(Request $request, ThongKeService $thongKeService): View
    {
        $data = $request->validate([
            'tu_ngay' => ['nullable', 'date'],
            'den_ngay' => ['nullable', 'date', 'after_or_equal:tu_ngay'],
            'chi_nhanh_id' => ['nullable', 'exists:chi_nhanh,id'],
            'nam' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        [$tuNgay, $denNgay] = $thongKeService->khoangNgayMacDinh(
            $data['tu_ngay'] ?? null,
            $data['den_ngay'] ?? null
        );
        $chiNhanhId = filled($data['chi_nhanh_id'] ?? null) ? (int) $data['chi_nhanh_id'] : null;
        $nam = (int) ($data['nam'] ?? now()->format('Y'));

        $tongQuan = $thongKeService->tongQuan($chiNhanhId, $tuNgay, $denNgay);
        $doanhThuTheoPhim = $thongKeService->doanhThuTheoPhim($chiNhanhId, $tuNgay, $denNgay);
        $doanhThuTheoNgay = $thongKeService->doanhThuTheoNgay($chiNhanhId, $tuNgay, $denNgay);
        $doanhThuTheoThang = $thongKeService->doanhThuTheoThang($chiNhanhId, $nam);
        $doanhThuTheoNguon = $thongKeService->doanhThuTheoNguon($chiNhanhId, $tuNgay, $denNgay);
        $doanhThuTheoChiNhanh = $chiNhanhId ? collect() : $thongKeService->doanhThuTheoChiNhanh($tuNgay, $denNgay);
        $tongGiamGia = $thongKeService->tongGiamGia($chiNhanhId, $tuNgay, $denNgay);
        $topCombo = $thongKeService->topCombo($chiNhanhId, $tuNgay, $denNgay);
        $tienChoHoanTra = $thongKeService->tienChoHoanTra($chiNhanhId, $tuNgay, $denNgay);
        $chiNhanhs = ChiNhanh::orderBy('ten_chi_nhanh')->get();

        return view('admin.thong_ke.index', compact(
            'tongQuan',
            'doanhThuTheoChiNhanh',
            'doanhThuTheoPhim',
            'doanhThuTheoNgay',
            'doanhThuTheoThang',
            'doanhThuTheoNguon',
            'tongGiamGia',
            'topCombo',
            'tienChoHoanTra',
            'chiNhanhs',
            'chiNhanhId',
            'tuNgay',
            'denNgay',
            'nam'
        ));
    }
}
