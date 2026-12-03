<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\NhanVien;
use App\Services\NhatKyThaoTacService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class QuanLyNhanVienController extends Controller
{
    private array $vaiTros = [
        'thu_ngan' => 'Thu ngân',
        'nhan_vien_ban_ve' => 'Nhân viên bán vé',
        'nhan_vien_dich_vu' => 'Nhân viên dịch vụ',
        'nhan_vien_soat_ve' => 'Nhân viên soát vé',
        'ky_thuat_vien' => 'Kỹ thuật viên',
    ];

    public function danhSach(Request $request)
    {
        $chiNhanhId = $this->chiNhanhDangQuanLy();
        $boLoc = $request->validate([
            'keyword' => ['nullable', 'string', 'max:255'],
            'vai_tro' => ['nullable', Rule::in(array_keys($this->vaiTros))],
            'trang_thai' => ['nullable', Rule::in(['dang_lam', 'da_nghi'])],
        ]);

        $homNay = now()->toDateString();
        $nhanViens = NhanVien::with([
                'chiNhanh',
                'nhatKyDangXuatGanNhat',
                'phanCas' => fn ($query) => $query->whereDate('ngay_lam', $homNay)->orderBy('gio_bat_dau'),
            ])
            ->where('chi_nhanh_id', $chiNhanhId)
            ->whereIn('vai_tro', array_keys($this->vaiTros))
            ->when($boLoc['keyword'] ?? null, function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('ho_ten', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%")
                        ->orWhere('so_dien_thoai', 'like', "%{$keyword}%");
                });
            })
            ->when($boLoc['vai_tro'] ?? null, fn ($query, $vaiTro) => $query->where('vai_tro', $vaiTro))
            ->when($boLoc['trang_thai'] ?? null, fn ($query, $trangThai) => $query->where('trang_thai', $trangThai))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $vaiTros = $this->vaiTros;

        return view('staff.quan_ly_nhan_vien.danh_sach', compact('nhanViens', 'vaiTros'));
    }

    public function themMoi()
    {
        $this->chiNhanhDangQuanLy();

        return view('staff.quan_ly_nhan_vien.form', [
            'nhanVien' => new NhanVien(),
            'vaiTros' => $this->vaiTros,
            'action' => route('staff.quanly.nhanvien.luu'),
            'method' => 'POST',
        ]);
    }

    public function luu(Request $request)
    {
        $data = $this->validateDuLieu($request);
        $data['chi_nhanh_id'] = $this->chiNhanhDangQuanLy();
        $data['password'] = Hash::make($data['password'] ?? '123456');

        DB::transaction(function () use ($data) {
            $nhanVien = NhanVien::create($data);
            $this->ghiNhatKy($nhanVien, 'tao', null, $this->anhChupNhanVien($nhanVien));
        });

        return redirect()->route('staff.quanly.nhanvien.danhsach')->with('thongbao', 'Thêm nhân viên thành công.');
    }

    public function sua(NhanVien $nhanVien)
    {
        $this->kiemTraQuyen($nhanVien);

        return view('staff.quan_ly_nhan_vien.form', [
            'nhanVien' => $nhanVien,
            'vaiTros' => $this->vaiTros,
            'action' => route('staff.quanly.nhanvien.capnhat', $nhanVien),
            'method' => 'PUT',
        ]);
    }

    public function capNhat(Request $request, NhanVien $nhanVien)
    {
        $this->kiemTraQuyen($nhanVien);

        $data = $this->validateDuLieu($request, $nhanVien);
        $data['chi_nhanh_id'] = $this->chiNhanhDangQuanLy();

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        DB::transaction(function () use ($nhanVien, $data) {
            $nhanVien = NhanVien::lockForUpdate()->findOrFail($nhanVien->id);
            $this->kiemTraQuyen($nhanVien);
            $truoc = $this->anhChupNhanVien($nhanVien);
            $nhanVien->update($data);
            $this->ghiNhatKy($nhanVien, 'sua', $truoc, $this->anhChupNhanVien($nhanVien), isset($data['password']));
        });

        return redirect()->route('staff.quanly.nhanvien.danhsach')->with('thongbao', 'Cập nhật nhân viên thành công.');
    }

    public function doiTrangThai(NhanVien $nhanVien)
    {
        $this->kiemTraQuyen($nhanVien);

        DB::transaction(function () use ($nhanVien) {
            $nhanVien = NhanVien::lockForUpdate()->findOrFail($nhanVien->id);
            $this->kiemTraQuyen($nhanVien);
            $truoc = $this->anhChupNhanVien($nhanVien);
            $nhanVien->update([
                'trang_thai' => $nhanVien->trang_thai === 'dang_lam' ? 'da_nghi' : 'dang_lam',
            ]);
            $this->ghiNhatKy($nhanVien, 'doi_trang_thai', $truoc, $this->anhChupNhanVien($nhanVien));
        });

        return back()->with('thongbao', 'Đã đổi trạng thái nhân viên.');
    }

    private function anhChupNhanVien(NhanVien $nhanVien): array
    {
        return $nhanVien->only(['ho_ten', 'email', 'so_dien_thoai', 'vai_tro', 'trang_thai']);
    }

    private function ghiNhatKy(NhanVien $nhanVien, string $hanhDong, ?array $truoc, array $sau, bool $doiMatKhau = false): void
    {
        $dongTu = ['tao' => 'thêm nhân viên', 'sua' => 'sửa hồ sơ nhân viên', 'doi_trang_thai' => 'đổi trạng thái nhân viên'][$hanhDong];
        $tomTat = auth('staff')->user()->ho_ten.' đã '.$dongTu.' '.$nhanVien->ho_ten.'.';
        if ($doiMatKhau) {
            $tomTat .= ' Đặt lại mật khẩu.';
        }
        app(NhatKyThaoTacService::class)->ghi('nhan_vien.'.$hanhDong, $nhanVien->chi_nhanh_id, $tomTat, [
            'doi_tuong' => $nhanVien, 'nhan_vien_lien_quan_id' => $nhanVien->id, 'truoc' => $truoc, 'sau' => $sau,
        ]);
    }

    private function validateDuLieu(Request $request, ?NhanVien $nhanVien = null): array
    {
        return $request->validate([
            'ho_ten' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('nhan_vien', 'email')->ignore($nhanVien?->id),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'so_dien_thoai' => 'nullable|string|max:15',
            'vai_tro' => ['required', Rule::in(array_keys($this->vaiTros))],
            'trang_thai' => 'required|in:dang_lam,da_nghi',
        ]);
    }

    private function kiemTraQuyen(NhanVien $nhanVien): void
    {
        if ((int) $nhanVien->chi_nhanh_id !== $this->chiNhanhDangQuanLy()) {
            abort(403, 'Bạn không được quản lý nhân viên ngoài chi nhánh.');
        }

        if (! array_key_exists($nhanVien->vai_tro, $this->vaiTros)) {
            abort(403, 'Quản lý chi nhánh không được sửa tài khoản cấp cao.');
        }
    }

    private function chiNhanhDangQuanLy(): int
    {
        $chiNhanhId = auth('staff')->user()->chi_nhanh_id;
        abort_if(! $chiNhanhId, 403, 'Tài khoản chưa được phân công chi nhánh.');

        return (int) $chiNhanhId;
    }
}
