<?php

namespace App\Services;

use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SuatChieuService
{
    public const TRANG_THAI_PHIM_CHO_PHEP = ['dang_chieu', 'sap_chieu'];
    public const DINH_DANG = ['2D' => '2D', '3D' => '3D', 'IMAX' => 'IMAX', '4DX' => '4DX'];
    public const NGON_NGU_HIEN_THI = [
        'Phụ đề Việt' => 'Phụ đề Việt', 'Lồng tiếng Việt' => 'Lồng tiếng Việt', 'Thuyết minh' => 'Thuyết minh',
    ];

    public function tao(Request $request, ?int $chiNhanhId = null): SuatChieu
    {
        $data = $this->validateData($request);

        return DB::transaction(function () use ($data, $chiNhanhId) {
            // Serialize creation in the same room, including Admin and Manager requests.
            $phong = PhongChieu::lockForUpdate()->findOrFail($data['phong_chieu_id']);
            if ($chiNhanhId !== null) {
                abort_unless((int) $phong->chi_nhanh_id === $chiNhanhId, 403, 'Bạn chỉ được thêm suất chiếu trong chi nhánh của mình.');
            }
            $this->kiemTraTrangThaiTaiThoiDiemLuu($data);
            $this->kiemTraTrungLich($data, app(SuatChieuKhaDungService::class));

            return SuatChieu::create($data);
        });
    }

    public function validateData(Request $request): array
    {
        $data = $request->validate([
            'phim_id' => ['required', 'integer', 'exists:phim,id'],
            'phong_chieu_id' => ['required', 'integer', 'exists:phong_chieu,id'],
            'ngay_chieu' => ['required', 'date'],
            'gio_bat_dau' => ['required', 'date_format:H:i'],
            'gio_ket_thuc' => ['required', 'date_format:H:i'],
            'gia_ve_goc' => ['required', 'numeric', 'min:0'],
            'gia_ve_doi' => ['required', 'numeric', 'min:0'],
            'dinh_dang' => ['nullable', 'in:2D,3D,IMAX,4DX'],
            'ngon_ngu_hien_thi' => ['nullable', 'in:Phụ đề Việt,Lồng tiếng Việt,Thuyết minh'],
            'ghi_chu' => ['nullable', 'string', 'max:255'],
        ], [
            'phim_id.required' => 'Chọn phim cho suất chiếu.',
            'phong_chieu_id.required' => 'Chọn phòng chiếu.',
            'ngay_chieu.required' => 'Chọn ngày chiếu.',
            'gio_bat_dau.required' => 'Chọn giờ bắt đầu.',
            'gio_ket_thuc.required' => 'Chọn giờ kết thúc.',
            'gia_ve_goc.required' => 'Nhập giá ghế thường.',
            'gia_ve_doi.required' => 'Nhập giá ghế đôi.',
        ]);

        $data['dinh_dang'] = ($data['dinh_dang'] ?? null) ?: '2D';
        $data['ngon_ngu_hien_thi'] = ($data['ngon_ngu_hien_thi'] ?? null) ?: 'Phụ đề Việt';
        $data['ngay_chieu'] = Carbon::parse($data['ngay_chieu'])->format('Y-m-d');

        $batDau = Carbon::parse($data['ngay_chieu'] . ' ' . $data['gio_bat_dau']);
        $ketThuc = Carbon::parse($data['ngay_chieu'] . ' ' . $data['gio_ket_thuc']);

        if ($ketThuc->lte($batDau)) {
            throw ValidationException::withMessages(['gio_ket_thuc' => 'Giờ kết thúc phải sau giờ bắt đầu.']);
        }

        return $data;
    }

    public function kiemTraTrangThaiTaiThoiDiemLuu(array $data): void
    {
        $phim = Phim::findOrFail($data['phim_id']);
        $phong = PhongChieu::with('chiNhanh')->findOrFail($data['phong_chieu_id']);

        if (! in_array($phim->trang_thai, self::TRANG_THAI_PHIM_CHO_PHEP, true)) {
            throw ValidationException::withMessages(['phim_id' => 'Phim này không còn ở trạng thái được lập suất.']);
        }

        if ($phong->trang_thai !== 'hoat_dong') {
            throw ValidationException::withMessages(['phong_chieu_id' => 'Phòng chiếu đang bảo trì, không thể tạo suất.']);
        }

        if ($phong->chiNhanh?->trang_thai !== 'hoat_dong') {
            throw ValidationException::withMessages(['phong_chieu_id' => 'Chi nhánh đang tạm ngừng, không thể tạo suất.']);
        }
    }

    public function kiemTraTrungLich(array $data, SuatChieuKhaDungService $khaDungService, ?int $boQuaSuatChieuId = null): void
    {
        $batDau = Carbon::parse($data['ngay_chieu'].' '.$data['gio_bat_dau']);
        $ketThuc = Carbon::parse($data['ngay_chieu'].' '.$data['gio_ket_thuc']);
        if (app(DatBaoPhongService::class)->trungPhong((int) $data['phong_chieu_id'], $batDau, $ketThuc)) {
            throw ValidationException::withMessages(['gio_bat_dau' => 'Phòng đã được giữ cho đơn bao phòng trong khung giờ này.']);
        }

        $suatTrung = $khaDungService->suatChieuBiTrung(
            (int) $data['phong_chieu_id'],
            $data['ngay_chieu'],
            $data['gio_bat_dau'],
            $data['gio_ket_thuc'],
            $boQuaSuatChieuId
        );

        if (! $suatTrung) {
            return;
        }

        $tenPhim = $suatTrung->phim?->ten_phim ?: 'phim khác';
        $gioBatDau = Carbon::parse($suatTrung->gio_bat_dau)->format('H:i');
        $gioKetThuc = Carbon::parse($suatTrung->gio_ket_thuc)->format('H:i');

        throw ValidationException::withMessages([
            'gio_bat_dau' => 'Trùng với suất ' . $gioBatDau . ' - ' . $gioKetThuc . ' cua "' . $tenPhim . '".',
        ]);
    }

}
