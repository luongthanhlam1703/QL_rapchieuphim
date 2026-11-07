<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\PhanCa;
use App\Models\YeuCauCa;
use App\Services\YeuCauCaService;
use Illuminate\Http\Request;

class YeuCauCaController extends Controller
{
    public function gui(Request $request, PhanCa $phanCa, YeuCauCaService $service)
    {
        $data = $request->validate(['loai' => 'required|in:nghi,doi_ca', 'ly_do' => 'required|string|max:1000', 'nhan_vien_thay_id' => 'nullable|required_if:loai,doi_ca|integer|min:1']);
        $service->gui(auth('staff')->user(), $phanCa, $data);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã gửi yêu cầu. Lịch ca giữ nguyên cho đến khi quản lý duyệt.']);
        }

        return back()->with('thongbao', 'Đã gửi yêu cầu. Lịch ca giữ nguyên cho đến khi quản lý duyệt.');
    }

    public function index(Request $request)
    {
        $data = $request->validate(['trang_thai' => 'nullable|in:cho_duyet,da_duyet,tu_choi,tat_ca']);
        $trangThai = $data['trang_thai'] ?? 'cho_duyet';
        $yeuCaus = YeuCauCa::with('nhanVien', 'nhanVienThay', 'nguoiDuyet')->where('chi_nhanh_id', auth('staff')->user()->chi_nhanh_id)
            ->when($trangThai !== 'tat_ca', fn ($q) => $q->where('trang_thai', $trangThai))->latest()->paginate(15)->withQueryString();

        return view('staff.nhan_su.yeu_cau', compact('yeuCaus', 'trangThai'));
    }

    public function duyet(Request $request, YeuCauCa $yeuCau, YeuCauCaService $service)
    {
        abort_unless((int) $yeuCau->chi_nhanh_id === (int) auth('staff')->user()->chi_nhanh_id, 403);
        $data = $request->validate(['quyet_dinh' => 'required|in:duyet,tu_choi', 'phan_hoi' => 'nullable|required_if:quyet_dinh,tu_choi|string|max:1000']);
        $service->duyet(auth('staff')->user(), $yeuCau, $data);

        return back()->with('thongbao', 'Đã xử lý yêu cầu và gửi thông báo cho nhân viên.');
    }
}
