<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ThanhToanOnline;
use App\Models\Ve;
use App\Services\SuatChieuKhaDungService;
use App\Services\ThongKeService;
use Illuminate\Http\Request;

class SoatVeController extends Controller
{
    public function index(Request $request, ThongKeService $thongKeService)
    {
        $ngay = $request->validate(['ngay' => 'nullable|date_format:Y-m-d'])['ngay'] ?? now()->toDateString();
        $nhanVien = auth('staff')->user();
        abort_if($nhanVien->vai_tro !== 'admin' && ! $nhanVien->chi_nhanh_id, 403, 'Tài khoản chưa được phân công chi nhánh.');
        $thongKeCaNhan = $nhanVien->vai_tro !== 'admin'
            ? $thongKeService->thongKeSoatVe($nhanVien->id, $nhanVien->chi_nhanh_id, $ngay, $ngay)
            : null;
        $veTaiChiNhanh = fn () => Ve::query()
            ->when($nhanVien->vai_tro !== 'admin', fn ($query) => $query->whereHas(
                'suatChieu.phongChieu',
                fn ($phong) => $phong->where('chi_nhanh_id', $nhanVien->chi_nhanh_id)
            ));
        $veChuaSoatQuery = $veTaiChiNhanh()
            ->where('trang_thai', 'da_thanh_toan')
            ->where('da_soat_ve', false)
            ->whereHas('suatChieu', fn ($query) => $query->whereDate('ngay_chieu', $ngay));
        $soVeChuaSoat = (clone $veChuaSoatQuery)->count();
        $veChuaSoat = (clone $veChuaSoatQuery)
            ->with('ghe', 'suatChieu.phim', 'suatChieu.phongChieu')
            ->orderBy('suat_chieu_id')
            ->paginate(10, ['*'], 'chua_soat_page')
            ->withQueryString();
        $veDaSoatQuery = $veTaiChiNhanh()->whereNotNull('soat_luc')->whereDate('soat_luc', $ngay);
        $soVeDaSoat = (clone $veDaSoatQuery)->count();
        $veDaSoat = (clone $veDaSoatQuery)
            ->with('ghe', 'suatChieu.phim', 'suatChieu.phongChieu')
            ->orderByDesc('soat_luc')
            ->paginate(15, ['*'], 'da_soat_page')
            ->withQueryString();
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
            've', 'veList', 'donThanhToan', 'thongBaoMaDon', 'lyDoKhongTheSoat', 'ngay', 'soVeChuaSoat', 'veChuaSoat', 'soVeDaSoat', 'veDaSoat', 'thongKeCaNhan'
        ));
    }

    public function xacNhan(Ve $ve)
    {
        $this->kiemTraChiNhanh($ve);

        if ($ve->trang_thai !== 'da_thanh_toan') {
            return back()->withErrors('Vé chưa thanh toán hoặc đã hủy.');
        }

        if ($ve->da_soat_ve) {
            return back()->withErrors('Vé này đã được soát trước đó.');
        }

        if ($lyDo = app(SuatChieuKhaDungService::class)->lyDoKhongTheSoat($ve->suatChieu)) {
            return back()->withErrors($lyDo);
        }

        $daCapNhat = Ve::whereKey($ve->id)
            ->where('trang_thai', 'da_thanh_toan')
            ->where('da_soat_ve', false)
            ->update(['da_soat_ve' => true, 'soat_luc' => now(), 'soat_boi' => auth('staff')->user()->ho_ten, 'soat_boi_id' => auth('staff')->id()]);

        if (! $daCapNhat) {
            return back()->withErrors('Vé này đã được soát hoặc không còn hợp lệ.');
        }

        return redirect()
            ->route('staff.soat_ve', ['ma_ve' => $ve->ma_ve])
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

        $soVeVuaSoat = Ve::whereIn('id', $veHopLe->pluck('id'))
            ->where('trang_thai', 'da_thanh_toan')
            ->where('da_soat_ve', false)
            ->update(['da_soat_ve' => true, 'soat_luc' => now(), 'soat_boi' => auth('staff')->user()->ho_ten, 'soat_boi_id' => auth('staff')->id()]);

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
