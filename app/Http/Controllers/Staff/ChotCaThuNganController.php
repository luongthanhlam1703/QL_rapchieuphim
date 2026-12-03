<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\PhanCa;
use App\Services\ChotCaThuNganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChotCaThuNganController extends Controller
{
    public function danhSach(Request $request)
    {
        $staff = auth('staff')->user();
        abort_unless($staff->chi_nhanh_id, 403);
        $quanLy = $staff->vai_tro === 'quan_ly';
        $ca = PhanCa::with('nhanVien', 'chotThuNgan')
            ->where('chi_nhanh_id', $staff->chi_nhanh_id)->where('trang_thai', 'di_lam')
            ->whereNotNull('bat_dau_thuc_te')->whereNotNull('ket_thuc_thuc_te')
            ->when(! $quanLy, fn ($q) => $q->where('nhan_vien_id', $staff->id))
            ->when($quanLy && $request->boolean('cho_duyet'), fn ($q) => $q->whereHas('chotThuNgan', fn ($q) => $q->whereNull('xac_nhan_luc')))
            ->where(fn ($q) => $q->whereHas('nhanVien', fn ($q) => $q->where('vai_tro', 'thu_ngan'))->orWhereHas('chotThuNgan'))
            ->latest('ket_thuc_thuc_te')->paginate(20)->withQueryString();

        return view('staff.chot_ca.danh_sach', compact('ca', 'quanLy'));
    }

    public function xem(PhanCa $phanCa, ChotCaThuNganService $service)
    {
        $quanLy = $this->kiemTraCa($phanCa);
        $phanCa->load('nhanVien', 'chotThuNgan.nguoiXacNhan');
        $phieu = $phanCa->chotThuNgan;
        $heThong = $phieu?->xac_nhan_luc ? $phieu->so_he_thong : $service->soHeThong($phanCa);

        return view('staff.chot_ca.chi_tiet', compact('phanCa', 'quanLy', 'phieu', 'heThong'));
    }

    public function gui(Request $request, PhanCa $phanCa, ChotCaThuNganService $service)
    {
        $rules = ['ghi_chu' => 'nullable|string|max:2000'];
        foreach (array_keys(ChotCaThuNganService::KHOAN) as $khoan) {
            $rules['thuc_te.'.$khoan] = 'required|integer|min:0|max:999999999999';
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($phanCa, $service, $data) {
            $ca = PhanCa::whereKey($phanCa->id)->lockForUpdate()->firstOrFail();
            abort_if($this->kiemTraCa($ca), 403);
            if ($ca->chotThuNgan?->xac_nhan_luc) {
                throw ValidationException::withMessages(['ca' => 'Quản lý đã xác nhận, phiếu không còn sửa được.']);
            }
            $heThong = $service->soHeThong($ca);
            $thucTe = [];
            foreach (array_keys(ChotCaThuNganService::KHOAN) as $khoan) {
                $thucTe[$khoan] = (int) $data['thuc_te'][$khoan];
            }
            $ca->chotThuNgan()->updateOrCreate([], [
                'so_he_thong' => $heThong, 'so_thuc_te' => $thucTe, 'ghi_chu_thu_ngan' => $data['ghi_chu'] ?? null,
            ]);
        }, 3);

        return back()->with('thongbao', 'Đã gửi số liệu chốt ca cho quản lý.');
    }

    public function xacNhan(Request $request, PhanCa $phanCa, ChotCaThuNganService $service)
    {
        $data = $request->validate(['ghi_chu' => 'nullable|string|max:2000']);

        DB::transaction(function () use ($phanCa, $data, $service) {
            $ca = PhanCa::whereKey($phanCa->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->kiemTraCa($ca), 403);
            $phieu = $ca->chotThuNgan;
            if (! $phieu || $phieu->xac_nhan_luc) {
                throw ValidationException::withMessages(['ca' => 'Phiếu chưa được gửi hoặc đã xác nhận.']);
            }
            $heThong = $service->soHeThong($ca);
            if ($phieu->so_thuc_te != $heThong && blank($data['ghi_chu'] ?? null)) {
                throw ValidationException::withMessages(['ghi_chu' => 'Ghi lý do chênh lệch trước khi xác nhận.']);
            }
            $phieu->update(['so_he_thong' => $heThong, 'ghi_chu_quan_ly' => $data['ghi_chu'] ?? null,
                'xac_nhan_luc' => now(), 'xac_nhan_boi' => auth('staff')->id()]);
        }, 3);

        return back()->with('thongbao', 'Đã xác nhận chốt ca thu ngân.');
    }

    private function kiemTraCa(PhanCa $ca): bool
    {
        $staff = auth('staff')->user();
        $quanLy = $staff->vai_tro === 'quan_ly';
        abort_unless($staff->chi_nhanh_id && (int) $staff->chi_nhanh_id === (int) $ca->chi_nhanh_id
            && ($quanLy || ($staff->vai_tro === 'thu_ngan' && (int) $staff->id === (int) $ca->nhan_vien_id)), 403);
        abort_unless($ca->trang_thai === 'di_lam' && $ca->bat_dau_thuc_te && $ca->ket_thuc_thuc_te
            && ($ca->nhanVien?->vai_tro === 'thu_ngan' || $ca->chotThuNgan), 404);

        return $quanLy;
    }
}
