<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\NhanVien;
use App\Models\NhatKyThaoTac;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class NhatKyThaoTacController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth('staff')->user()->vai_tro === 'quan_ly', 403);
        $chiNhanhId = auth('staff')->user()->chi_nhanh_id;
        abort_unless($chiNhanhId, 403);
        $boLoc = $request->validate([
            'nhom' => 'nullable|in:phan_ca,yeu_cau_ca,nhan_vien',
            'nhan_vien_id' => 'nullable|integer|min:1',
            'tu_ngay' => 'nullable|date_format:Y-m-d',
            'den_ngay' => ['nullable', 'date_format:Y-m-d', ...($request->filled('tu_ngay') ? ['after_or_equal:tu_ngay'] : [])],
        ]);
        $nhanViens = NhanVien::where('chi_nhanh_id', $chiNhanhId)->orderBy('ho_ten')->get();
        if (! empty($boLoc['nhan_vien_id']) && ! $nhanViens->contains('id', (int) $boLoc['nhan_vien_id'])) {
            abort(403, 'Bạn không được xem nhật ký của chi nhánh khác.');
        }
        $nhatKys = NhatKyThaoTac::with(['nguoiThucHien', 'nhanVienLienQuan'])
            ->where('chi_nhanh_id', $chiNhanhId)
            ->when($boLoc['nhom'] ?? null, fn ($q, $nhom) => $q->whereIn('hanh_dong', array_values(array_filter(
                array_keys(NhatKyThaoTac::HANH_DONG), fn ($key) => str_starts_with($key, $nhom.'.')
            ))))
            ->when($boLoc['nhan_vien_id'] ?? null, fn ($q, $id) => $q->where('nhan_vien_lien_quan_id', $id))
            ->when($boLoc['tu_ngay'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($boLoc['den_ngay'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->latest('created_at')->orderByDesc('id')->paginate(30)->withQueryString();
        $tenNhanViens = $nhanViens->pluck('ho_ten', 'id')->all();
        foreach ($nhatKys as $nhatKy) {
            $nhatKy->chi_tiet = $this->chiTiet($nhatKy, $tenNhanViens);
        }
        $hanhDongs = NhatKyThaoTac::HANH_DONG;

        return view('staff.nhat_ky_thao_tac.index', compact('nhatKys', 'nhanViens', 'hanhDongs'));
    }

    private function chiTiet(NhatKyThaoTac $log, array $tenNhanViens): array
    {
        $labels = [
            'ngay_lam' => 'Ngày làm', 'gio_bat_dau' => 'Giờ bắt đầu', 'gio_ket_thuc' => 'Giờ kết thúc',
            'trang_thai' => 'Trạng thái', 'nhan_vien_id' => 'Nhân viên', 'nhan_vien' => 'Họ tên nhân viên',
            'ghi_chu' => 'Ghi chú', 'loai' => 'Loại yêu cầu', 'nhan_vien_thay_id' => 'Nhân viên thay',
            'phan_hoi' => 'Phản hồi', 'nguoi_xin' => 'Người xin', 'nguoi_thay' => 'Người thay',
            'ho_ten' => 'Họ tên', 'email' => 'Email', 'so_dien_thoai' => 'Số điện thoại', 'vai_tro' => 'Vai trò',
        ];
        $values = [
            'di_lam' => 'Đi làm', 'nghi' => 'Nghỉ', 'co_phep' => 'Nghỉ có phép',
            'cho_duyet' => 'Chờ duyệt', 'da_duyet' => 'Đã duyệt', 'tu_choi' => 'Từ chối', 'doi_ca' => 'Đổi ca',
            'dang_lam' => 'Đang làm', 'da_nghi' => 'Đã nghỉ', 'thu_ngan' => 'Thu ngân',
            'nhan_vien_ban_ve' => 'Nhân viên bán vé', 'nhan_vien_dich_vu' => 'Nhân viên dịch vụ',
            'nhan_vien_soat_ve' => 'Nhân viên soát vé', 'ky_thuat_vien' => 'Kỹ thuật viên',
        ];
        $truoc = Arr::dot($log->truoc ?? []);
        $sau = Arr::dot($log->sau ?? []);
        $result = [];
        foreach (array_unique([...array_keys($truoc), ...array_keys($sau)]) as $key) {
            // Only render known fields; never expose unexpected sensitive snapshot keys.
            $field = Arr::last(explode('.', $key));
            if (! isset($labels[$field]) || (($truoc[$key] ?? null) === ($sau[$key] ?? null))) {
                continue;
            }
            $format = function ($value) use ($field, $values, $tenNhanViens) {
                if ($value === null || $value === '') {
                    return '—';
                }
                if (in_array($field, ['nhan_vien_id', 'nhan_vien_thay_id'], true)) {
                    return $tenNhanViens[$value] ?? 'Nhân viên #'.$value;
                }
                if ($field === 'ngay_lam') {
                    return \Carbon\Carbon::parse($value)->format('d/m/Y');
                }

                return in_array($field, ['trang_thai', 'vai_tro', 'loai'], true) ? ($values[$value] ?? $value) : $value;
            };
            $result[] = [
                'nhan' => (str_starts_with($key, 'ca.') ? 'Ca · ' : '').$labels[$field],
                'truoc' => $format($truoc[$key] ?? null), 'sau' => $format($sau[$key] ?? null),
            ];
        }

        return $result;
    }
}
