<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\DatBaoPhong;
use App\Models\ThanhToanOnline;
use App\Models\Ve;
use App\Models\SuatChieu;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\SuatChieuKhaDungService;
use App\Services\ThongKeService;
use Illuminate\Http\Request;

class SoatVeController extends Controller
{
    public function index(Request $request, ThongKeService $thongKeService)
    {
        $filters = $request->validate([
            'ngay' => 'nullable|date_format:Y-m-d', 'suat_chieu_id' => 'nullable|integer|min:1',
            'nguon' => 'nullable|in:truc_tiep,online,tat_ca', 'trang_thai' => 'nullable|in:chua_vao,da_vao,tat_ca',
            'q' => 'nullable|string|max:100', 'ma_ve' => 'nullable|string|max:100',
        ]);
        $ngay = $filters['ngay'] ?? now()->toDateString();
        $nguon = $filters['nguon'] ?? 'tat_ca';
        $trangThai = $filters['trang_thai'] ?? 'chua_vao';
        $suatChieuId = (int) ($filters['suat_chieu_id'] ?? 0);
        $tuKhoa = trim($filters['q'] ?? '');
        $nhanVien = auth('staff')->user();
        abort_if($nhanVien->vai_tro !== 'admin' && ! $nhanVien->chi_nhanh_id, 403, 'Tài khoản chưa được phân công chi nhánh.');
        $thongKeCaNhan = $nhanVien->vai_tro !== 'admin'
            ? $thongKeService->thongKeSoatVe($nhanVien->id, $nhanVien->chi_nhanh_id, $ngay, $ngay) : null;
        $suatChieus = SuatChieu::with('phim', 'phongChieu')->whereDate('ngay_chieu', $ngay)
            ->when($nhanVien->vai_tro !== 'admin', fn ($query) => $query->whereHas('phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $nhanVien->chi_nhanh_id)))
            ->orderBy('gio_bat_dau')->get();
        abort_if($suatChieuId && ! $suatChieus->contains('id', $suatChieuId), 403, 'Suất chiếu không thuộc ngày/chi nhánh được chọn.');
        // All totals use the same paid-ticket cohort and show date, including overnight shows.
        $cohort = Ve::query()->where('trang_thai', 'da_thanh_toan')
            ->whereHas('suatChieu', fn ($query) => $query->whereDate('ngay_chieu', $ngay))
            ->when($nhanVien->vai_tro !== 'admin', fn ($query) => $query->whereHas('suatChieu.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $nhanVien->chi_nhanh_id)))
            ->when($suatChieuId, fn ($query) => $query->where('suat_chieu_id', $suatChieuId))
            ->when($nguon !== 'tat_ca', fn ($query) => $query->where('nguon_dat', $nguon));
        $tongVeDaBan = (clone $cohort)->count();
        $soVeDaSoat = (clone $cohort)->where('da_soat_ve', true)->count();
        $soVeChuaSoat = $tongVeDaBan - $soVeDaSoat;
        $veDanhSach = (clone $cohort)->with('ghe', 'suatChieu.phim', 'suatChieu.phongChieu')
            ->when($trangThai !== 'tat_ca', fn ($query) => $query->where('da_soat_ve', $trangThai === 'da_vao'))
            ->when($tuKhoa !== '', fn ($query) => $query->where(fn ($query) => $query->where('ma_ve', 'like', "%{$tuKhoa}%")
                ->orWhere('ma_dat_ve', 'like', "%{$tuKhoa}%")->orWhere('khach_ten', 'like', "%{$tuKhoa}%")))
            ->orderBy('suat_chieu_id')->orderByDesc('soat_luc')->orderBy('id')->paginate(15)->withQueryString();
        $ve = null;
        $donThanhToan = null;
        $veList = collect();
        $thongBaoMaDon = null;
        $lyDoKhongTheSoat = null;

        if ($request->filled('ma_ve')) {
            $maTraCuu = trim((string) $request->ma_ve);

            $veTheoMaDon = Ve::with('suatChieu.phongChieu')
                ->where('nguon_dat', 'truc_tiep')
                ->where('ma_dat_ve', $maTraCuu)
                ->first();

            if ($veTheoMaDon) {
                $this->kiemTraChiNhanh($veTheoMaDon);
                $thongBaoMaDon = $veTheoMaDon->trang_thai === 'cho_thanh_toan'
                    ? 'Chưa thể vào rạp: đây là QR mã đơn của quầy bán vé, đơn chưa được thu ngân xác nhận thanh toán. Hãy mang phiếu đến thu ngân.'
                    : 'Đây là QR mã đơn của quầy bán vé, không phải vé vào rạp. Hãy xuất trình QR mã vé do thu ngân in sau thanh toán.';
            }

            if (! $thongBaoMaDon) {
                $donThanhToan = ThanhToanOnline::where('ma_don', $maTraCuu)->first();
            }

            if (! $thongBaoMaDon && ! $donThanhToan && ! $ve) {
                $ve = Ve::with(['user', 'ghe', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh'])
                    ->where('ma_ve', $maTraCuu)
                    ->first();

                if ($ve) {
                    $this->kiemTraChiNhanh($ve);

                    if ($ve->nguon_dat === 'online') {
                        $donThanhToan = ThanhToanOnline::whereJsonContains('ve_ids', $ve->id)->first();
                    }
                }
            }

            if ($donThanhToan) {
                $veList = Ve::with(['user', 'ghe', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh'])
                    ->whereIn('id', $donThanhToan->ve_ids ?? [])
                    ->orderBy('id')
                    ->get();

                $veList->each(fn (Ve $ve) => $this->kiemTraChiNhanh($ve));
                $ve ??= $veList->first();
            } elseif ($ve) {
                $veList = collect([$ve]);
            }

            foreach ($veList as $item) {
                if ($item->trang_thai === 'da_thanh_toan' && ! $item->da_soat_ve) {
                    $lyDoKhongTheSoat = app(SuatChieuKhaDungService::class)->lyDoKhongTheSoat($item->suatChieu);
                    if ($lyDoKhongTheSoat) {
                        break;
                    }
                }
            }
        }

        return view('staff.dashboard.soat_ve', compact(
            've', 'veList', 'donThanhToan', 'thongBaoMaDon', 'lyDoKhongTheSoat', 'ngay', 'soVeChuaSoat', 'soVeDaSoat', 'thongKeCaNhan',
            'tongVeDaBan', 'veDanhSach', 'suatChieus', 'suatChieuId', 'nguon', 'trangThai', 'tuKhoa'
        ));
    }

    public function quet(Request $request)
    {
        $data = $request->validate(['ma_ve' => 'required|string|max:60', 'suat_chieu_id' => 'nullable|integer|min:1']);
        $code = strtoupper(trim($data['ma_ve']));
        if (str_starts_with($code, 'BPV-')) {
            $doan = $this->donDoan($code);

            return $request->expectsJson()
                ? response()->json(['message' => 'Đã đón đoàn bao phòng.', 'group' => $doan])
                : back()->with('thongbao', 'Đã đón đoàn bao phòng · '.$doan['room'].' · '.$doan['customer']);
        }
        $ve = Ve::where('ma_ve', $code)->first();
        if (! $ve) {
            $isOrder = Ve::where('ma_dat_ve', $code)->exists() || ThanhToanOnline::where('ma_don', $code)->exists();
            throw ValidationException::withMessages(['ma_ve' => $isOrder
                ? 'Đây là QR mã đơn, không phải vé vào rạp. Hãy quét QR từng vé đã thanh toán.'
                : 'Không tìm thấy vé. Kiểm tra QR vé điện tử, vé đã in hoặc mã QR bao phòng.']);
        }
        $ticket = $this->ghiNhanVaoRap($ve, (int) ($data['suat_chieu_id'] ?? 0));
        return response()->json(['message' => 'Vé hợp lệ — đã ghi nhận vào rạp.', 'ticket' => $ticket]);
    }

    private function donDoan(string $code): array
    {
        return DB::transaction(function () use ($code) {
            $don = DatBaoPhong::with('phongChieu', 'chiNhanh')->where('ma_vao_rap', $code)->lockForUpdate()->first();
            $loi = fn (string $message) => throw ValidationException::withMessages(['ma_ve' => $message]);
            if (! $don) {
                $loi('Không tìm thấy mã QR đón đoàn.');
            }
            abort_unless((int) auth('staff')->user()->chi_nhanh_id === (int) $don->chi_nhanh_id, 403, 'Đơn bao phòng thuộc chi nhánh khác.');
            if ($don->don_doan_luc) {
                $loi('Đã đón đoàn lúc '.$don->don_doan_luc->format('d/m/Y H:i:s').'.');
            }
            if ($don->trang_thai !== 'da_xac_nhan' || $don->da_thu !== $don->tong_tien) {
                $loi('Đơn bao phòng chưa đủ điều kiện vào rạp.');
            }
            if ($don->phongChieu->trang_thai !== 'hoat_dong' || $don->chiNhanh->trang_thai !== 'hoat_dong') {
                $loi('Phòng hoặc chi nhánh đang tạm ngừng. Vui lòng liên hệ quản lý.');
            }
            if (now()->lt($don->bat_dau->copy()->subHour()) || now()->gte($don->ket_thuc)) {
                $loi('Mã có hiệu lực từ 60 phút trước giờ chiếu đến hết lịch bao phòng.');
            }
            $don->update(['don_doan_luc' => now(), 'don_doan_boi' => auth('staff')->id()]);

            return [
                'code' => $don->ma_don, 'customer' => $don->nguoi_lien_he, 'room' => $don->phongChieu->ten_phong,
                'guests' => $don->so_khach, 'show' => $don->bat_dau->format('d/m/Y H:i'),
                'scanned_at' => $don->don_doan_luc->format('d/m/Y H:i:s'),
            ];
        }, 3);
    }

    private function ghiNhanVaoRap(Ve $ve, int $suatChieuId = 0): array
    {
        return DB::transaction(function () use ($ve, $suatChieuId) {
            $ve = Ve::with('ghe', 'suatChieu.phim', 'suatChieu.phongChieu')->whereKey($ve->id)->lockForUpdate()->firstOrFail();
            $this->kiemTraChiNhanh($ve);
            $reject = fn ($message) => throw ValidationException::withMessages(['ma_ve' => $message]);
            if ($ve->trang_thai !== 'da_thanh_toan') $reject($ve->hoanTien ? 'Vé đã hoàn tiền tại quầy, QR không còn hiệu lực.' : 'Vé chưa thanh toán hoặc đã hủy. Không cho vào rạp.');
            if ($ve->da_soat_ve) $reject('Vé đã vào rạp lúc '.($ve->soat_luc?->format('d/m/Y H:i:s') ?: 'trước đó').'. Không thể sử dụng lần nữa.');
            if ($suatChieuId && (int) $ve->suat_chieu_id !== $suatChieuId) $reject('Vé không thuộc suất chiếu đang chọn.');
            if ($ve->nguon_dat === 'online') {
                $payment = ThanhToanOnline::whereJsonContains('ve_ids', $ve->id)->first();
                if ($payment && ! in_array($payment->trang_thai, ['thanh_cong', 'da_thanh_toan'], true)) $reject('Đơn online chưa thanh toán thành công.');
            }
            if ($reason = app(SuatChieuKhaDungService::class)->lyDoKhongTheSoat($ve->suatChieu)) $reject($reason);
            $updated = Ve::whereKey($ve->id)->where('trang_thai', 'da_thanh_toan')->where('da_soat_ve', false)
                ->update(['da_soat_ve' => true, 'soat_luc' => now(), 'soat_boi' => auth('staff')->user()->ho_ten, 'soat_boi_id' => auth('staff')->id(),
                    'huy_cho_xac_nhan_den' => null, 'huy_du_lieu_cho' => null]);
            if (! $updated) $reject('Vé đã được soát hoặc không còn hợp lệ.');
            app(\App\Services\HuyVeService::class)->xoaAnhChoSauCommit($ve);
            return ['id' => $ve->id, 'code' => $ve->ma_ve, 'order' => $ve->ma_dat_ve,
                'customer' => $ve->khach_ten ?: $ve->bill_ten_khach ?: 'Khách tại quầy',
                'movie' => $ve->suatChieu->phim->ten_phim, 'room' => $ve->suatChieu->phongChieu->ten_phong,
                'seat' => $ve->ghe?->ky_hieu_ghe, 'show' => $ve->suatChieu->ngay_chieu.' '.$ve->suatChieu->gio_bat_dau,
                'scanned_at' => now()->format('d/m/Y H:i:s')];
        });
    }

    public function xacNhan(Ve $ve)
    {
        try { $this->ghiNhanVaoRap($ve); }
        catch (ValidationException $error) { return back()->withErrors($error->errors()); }
        return redirect()->route('staff.soat_ve', ['ma_ve' => $ve->ma_ve])
            ->with('thongbao', 'Soát vé thành công. Cho khách vào phòng.');
    }

    public function xacNhanDon(ThanhToanOnline $donThanhToan)
    {
        if (! in_array($donThanhToan->trang_thai, ['thanh_cong', 'da_thanh_toan'], true)) {
            return back()->withErrors('Đơn online chưa thanh toán thành công.');
        }

        $veList = Ve::with('suatChieu.phongChieu')
            ->whereIn('id', $donThanhToan->ve_ids ?? [])
            ->get();

        if ($veList->isEmpty()) {
            return back()->withErrors('Khong tim thay ve trong don nay.');
        }

        $veList->each(fn (Ve $ve) => $this->kiemTraChiNhanh($ve));

        $veHopLe = $veList->filter(fn (Ve $ve) => $ve->trang_thai === 'da_thanh_toan' && ! $ve->da_soat_ve);
        if ($veHopLe->isEmpty()) {
            return back()->withErrors('Đơn không còn vé đã thanh toán và chưa soát. Vé đã hủy không được vào rạp.');
        }

        foreach ($veHopLe as $ve) {
            if ($lyDo = app(SuatChieuKhaDungService::class)->lyDoKhongTheSoat($ve->suatChieu)) {
                return back()->withErrors($lyDo);
            }
        }

        $soVeVuaSoat = DB::transaction(function () use ($veHopLe) {
            $veHopLe = Ve::whereKey($veHopLe->modelKeys())->where('trang_thai', 'da_thanh_toan')
                ->where('da_soat_ve', false)->orderBy('id')->lockForUpdate()->get();
            foreach ($veHopLe as $ve) {
                app(\App\Services\HuyVeService::class)->xoaAnhChoSauCommit($ve);
                $ve->update(['da_soat_ve' => true, 'soat_luc' => now(), 'soat_boi' => auth('staff')->user()->ho_ten,
                    'soat_boi_id' => auth('staff')->id(), 'huy_cho_xac_nhan_den' => null, 'huy_du_lieu_cho' => null]);
            }

            return $veHopLe->count();
        }, 3);

        if (! $soVeVuaSoat) {
            return back()->withErrors('Các vé hợp lệ đã được soát bởi nhân viên khác.');
        }

        return redirect()
            ->route('staff.soat_ve', ['ma_ve' => $donThanhToan->ma_don])
            ->with('thongbao', 'Đã soát ' . $soVeVuaSoat . ' vé hợp lệ. Vé đã hủy hoặc đã soát không được tính.');
    }

    private function kiemTraChiNhanh(Ve $ve): void
    {
        $nhanVien = auth('staff')->user();

        if ($nhanVien->vai_tro === 'admin') {
            return;
        }

        if (! $nhanVien->chi_nhanh_id) {
            abort(403, 'Tài khoản chưa được phân công chi nhánh.');
        }

        $ve->loadMissing('suatChieu.phongChieu');

        if ((int) $ve->suatChieu->phongChieu->chi_nhanh_id !== (int) $nhanVien->chi_nhanh_id) {
            abort(403, 'Không được soát vé ngoài chi nhánh được phân công.');
        }
    }
}
