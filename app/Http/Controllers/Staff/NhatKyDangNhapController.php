<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\NhanVien;
use App\Models\NhatKyDangNhap;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NhatKyDangNhapController extends Controller
{
    private array $ketQuas = [
        'thanh_cong' => 'Thành công',
        'that_bai' => 'Thất bại',
        'dang_xuat' => 'Đăng xuất',
    ];

    private array $vaiTros = [
        'thu_ngan' => 'Thu ngân',
        'nhan_vien_ban_ve' => 'Nhân viên bán vé',
        'nhan_vien_dich_vu' => 'Nhân viên dịch vụ',
        'nhan_vien_soat_ve' => 'Nhân viên soát vé',
        'ky_thuat_vien' => 'Kỹ thuật viên',
    ];

    public function index(Request $request)
    {
        $chiNhanhId = $this->chiNhanhDangQuanLy();
        $boLoc = $request->validate([
            'nhan_vien_id' => ['nullable', 'integer'],
            'ket_qua' => ['nullable', Rule::in(array_keys($this->ketQuas))],
            'tu_ngay' => ['nullable', 'date'],
            'den_ngay' => ['nullable', 'date'],
        ]);

        $nhanViens = NhanVien::where('chi_nhanh_id', $chiNhanhId)
            ->orderBy('ho_ten')
            ->get();

        $nhanVienIds = $nhanViens->pluck('id');

        if (! empty($boLoc['nhan_vien_id']) && ! $nhanVienIds->contains((int) $boLoc['nhan_vien_id'])) {
            abort(403, 'Bạn không được xem nhật ký của chi nhánh khác.');
        }

        $nhatKys = NhatKyDangNhap::with('nhanVien')
            ->whereIn('nhan_vien_id', $nhanVienIds)
            ->when($boLoc['nhan_vien_id'] ?? null, fn ($query, $id) => $query->where('nhan_vien_id', $id))
            ->when($boLoc['ket_qua'] ?? null, fn ($query, $ketQua) => $query->where('ket_qua', $ketQua))
            ->when($boLoc['tu_ngay'] ?? null, fn ($query, $tuNgay) => $query->whereDate('created_at', '>=', $tuNgay))
            ->when($boLoc['den_ngay'] ?? null, fn ($query, $denNgay) => $query->whereDate('created_at', '<=', $denNgay))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        $ketQuas = $this->ketQuas;
        $vaiTros = $this->vaiTros;

        return view('staff.nhat_ky_dang_nhap.index', compact('nhatKys', 'nhanViens', 'ketQuas', 'vaiTros'));
    }

    private function chiNhanhDangQuanLy(): int
    {
        $chiNhanhId = auth('staff')->user()->chi_nhanh_id;
        abort_if(! $chiNhanhId, 403, 'Tài khoản chưa được phân công chi nhánh.');

        return (int) $chiNhanhId;
    }
}
