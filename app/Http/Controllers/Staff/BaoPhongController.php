<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\DatBaoPhong;
use App\Models\DoiSoatBaoPhong;
use App\Models\PhongChieu;
use App\Models\ThanhToanBaoPhong;
use App\Services\DatBaoPhongService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BaoPhongController extends Controller
{
    public const BO_LOC = [
        'cho_duyet' => 'Chờ duyệt',
        'con_phai_tra' => 'Còn phải trả',
        'sap_chieu' => 'Chiếu trong 24 giờ tới',
        'can_doi_soat' => 'Cần đối soát',
    ];

    public function index(Request $request)
    {
        $data = $request->validate(['loc' => ['nullable', Rule::in(array_keys(self::BO_LOC))]]);
        $loc = $data['loc'] ?? null;
        $dons = DatBaoPhong::with('phongChieu')->withExists(['thanhToans as can_doi_soat' => fn ($q) => $q->canDoiSoat()])
            ->where('chi_nhanh_id', $this->chiNhanh())
            ->when($loc === 'cho_duyet', fn ($q) => $q->where('trang_thai', 'cho_duyet'))
            ->when($loc === 'con_phai_tra', fn ($q) => $q->giuPhong()->whereNotNull('chap_nhan_luc')->whereColumn('da_thu', '<', 'tong_tien'))
            ->when($loc === 'sap_chieu', fn ($q) => $q->where('trang_thai', 'da_xac_nhan')->whereBetween('bat_dau', [now(), now()->addDay()]))
            ->when($loc === 'can_doi_soat', fn ($q) => $q->whereHas('thanhToans', fn ($lenh) => $lenh->canDoiSoat()))
            ->orderByRaw("CASE WHEN trang_thai = 'cho_duyet' THEN 0 ELSE 1 END")->latest()->paginate(15)->withQueryString();

        return view('staff.bao_phong.danh_sach', compact('dons', 'loc'));
    }

    public function show(DatBaoPhong $datBaoPhong)
    {
        $this->kiemTraChiNhanh($datBaoPhong);
        $don = $datBaoPhong->load('phongChieu', 'thanhToans.doiSoats');
        $phongs = PhongChieu::where('chi_nhanh_id', $don->chi_nhanh_id)->where('trang_thai', 'hoat_dong')
            ->where('suc_chua', '>=', $don->so_khach)->orderBy('ten_phong')->get();

        return view('staff.bao_phong.chi_tiet', compact('don', 'phongs'));
    }

    public function doiSoat(Request $request, DatBaoPhong $datBaoPhong, DatBaoPhongService $service)
    {
        $this->kiemTraChiNhanh($datBaoPhong);
        $data = $request->validate([
            'lenh_id' => 'required|integer',
            'ma_online' => 'required|string|max:48',
            'ket_qua' => ['required', Rule::in(array_keys(DoiSoatBaoPhong::KET_QUA))],
            'ma_chung_tu' => 'required|string|max:80',
            'ma_giao_dich' => 'required_if:ket_qua,da_thu|nullable|regex:/^[0-9]{1,30}$/D',
            'ghi_chu' => 'required|string|max:2000',
        ]);
        DB::transaction(function () use ($datBaoPhong, $data, $service) {
            PhongChieu::whereKey($datBaoPhong->phong_chieu_id)->lockForUpdate()->firstOrFail();
            $don = DatBaoPhong::whereKey($datBaoPhong->id)->lockForUpdate()->firstOrFail();
            $lenh = $don->thanhToans()->with('doiSoats')->findOrFail($data['lenh_id']);
            $cu = $lenh->doiSoats->firstWhere('ma_online', $data['ma_online']);
            if ($cu?->phat_sinh_luc && ! $cu->da_hoan_phat_sinh_luc) {
                $service->kiemTra($data['ket_qua'] === 'da_hoan', 'Giao dịch phát sinh đã được xác nhận thu, cần ghi nhận chứng từ hoàn.');
                $cu->update([
                    'da_hoan_phat_sinh_luc' => now(), 'chung_tu_hoan_phat_sinh' => $data['ma_chung_tu'],
                    'ghi_chu_hoan_phat_sinh' => $data['ghi_chu'], 'hoan_phat_sinh_boi' => auth('staff')->id(),
                ]);
                return;
            }
            $service->kiemTra($lenh->ma_online === $data['ma_online'] && $lenh->canDoiSoatGiaoDichHienTai(),
                'Giao dịch này không còn chờ đối soát.');
            $service->kiemTra($data['ket_qua'] !== 'khong_thu' || ! $lenh->ma_giao_dich,
                'VNPAY đã báo thu tiền. Hãy ghi nhận kết quả thu hoặc chứng từ hoàn.');
            $maGiaoDich = $data['ma_giao_dich'] ?? $lenh->ma_giao_dich;
            $service->kiemTra($data['ket_qua'] !== 'da_hoan'
                || ($maGiaoDich && (! $lenh->ma_giao_dich || $lenh->ma_giao_dich === $maGiaoDich)),
                'Cần mã giao dịch VNPAY đúng với khoản đã hoàn.');
            if ($data['ket_qua'] === 'da_thu') {
                $ma = $data['ma_giao_dich'];
                $service->kiemTra($service->duocThu($don)
                    && (! $lenh->ma_giao_dich || $lenh->ma_giao_dich === $ma)
                    && ! ThanhToanBaoPhong::whereKeyNot($lenh->id)->where('phuong_thuc', 'vnpay')->where('ma_giao_dich', $ma)->exists(),
                    'Đơn đã hết hạn hoặc mã giao dịch không hợp lệ. Kiểm tra chứng từ trước khi ghi nhận.');
                $service->ghiNhanThu($don, $lenh, 'vnpay', $ma);
                $lenh->update(['can_doi_soat_luc' => null]);
            }
            $lenh->doiSoats()->create([
                'ma_online' => $data['ma_online'], 'ket_qua' => $data['ket_qua'],
                'ma_giao_dich' => $maGiaoDich,
                'ma_chung_tu' => $data['ma_chung_tu'], 'ghi_chu' => $data['ghi_chu'], 'nhan_vien_id' => auth('staff')->id(),
            ]);
            if ($data['ket_qua'] !== 'da_thu') {
                $lenh->update(['ma_online' => null, 'online_het_han' => null, 'can_doi_soat_luc' => null,
                    'ma_giao_dich' => null, 'phuong_thuc' => null]);
            }
        }, 3);

        return back()->with('thongbao', 'Đã ghi nhận kết quả đối soát.');
    }

    public function baoGia(Request $request, DatBaoPhong $datBaoPhong, DatBaoPhongService $service)
    {
        $this->kiemTraChiNhanh($datBaoPhong);
        $data = $request->validate([
            'phong_chieu_id' => 'required|integer|exists:phong_chieu,id',
            'bat_dau' => 'required|date_format:Y-m-d\TH:i|after:now',
            'ket_thuc' => 'required|date_format:Y-m-d\TH:i|after:bat_dau',
            'han_thanh_toan' => 'required|date_format:Y-m-d\TH:i|after:now|before:bat_dau',
            'tong_tien' => 'required|integer|min:1|max:1000000000',
            'tien_coc' => 'nullable|integer|min:1|max:999999999',
            'phan_hoi' => 'nullable|string|max:2000',
        ]);
        $service->kiemTra(Carbon::parse($data['bat_dau'])->isSameDay(Carbon::parse($data['ket_thuc'])),
            'Giờ bắt đầu và kết thúc cần cùng ngày.');
        $service->baoGia($datBaoPhong, $data);

        return back()->with('thongbao', 'Đã gửi báo giá và tạo lệnh thanh toán.');
    }

    public function trangThai(Request $request, DatBaoPhong $datBaoPhong, DatBaoPhongService $service)
    {
        $this->kiemTraChiNhanh($datBaoPhong);
        $data = $request->validate([
            'trang_thai' => 'required|in:tu_choi,da_huy,hoan_thanh',
            'phan_hoi' => 'required_unless:trang_thai,hoan_thanh|nullable|string|max:2000',
            'da_hoan' => 'exclude_unless:trang_thai,da_huy|nullable|integer|min:0',
            'ma_hoan_tien' => ['exclude_unless:trang_thai,da_huy', 'nullable', 'string', 'max:80', Rule::unique('dat_bao_phong', 'ma_hoan_tien')],
        ]);
        DB::transaction(function () use ($datBaoPhong, $service, $data) {
            $don = DatBaoPhong::whereKey($datBaoPhong->id)->lockForUpdate()->firstOrFail();
            $hopLe = match ($data['trang_thai']) {
                'tu_choi' => $don->trang_thai === 'cho_duyet',
                'da_huy' => in_array($don->trang_thai, ['cho_thanh_toan', 'da_xac_nhan'], true) && $don->bat_dau->isFuture()
                    && ! $don->don_doan_luc && ! $don->thanhToans()->whereNull('da_thu_luc')->whereNotNull('ma_online')->exists(),
                'hoan_thanh' => $don->trang_thai === 'da_xac_nhan' && $don->don_doan_luc && $don->ket_thuc->isPast(),
            };
            $service->kiemTra((bool) $hopLe, 'Đơn hiện không đủ điều kiện chuyển sang trạng thái này.');
            $thayDoi = ['trang_thai' => $data['trang_thai']];
            if ($data['trang_thai'] !== 'hoan_thanh') {
                $thayDoi['phan_hoi'] = $data['phan_hoi'];
            }
            $thongTinHoan = '';
            if ($data['trang_thai'] === 'da_huy') {
                $hoan = (int) ($data['da_hoan'] ?? 0);
                $ma = $data['ma_hoan_tien'] ?? null;
                $service->kiemTra(($don->da_thu === 0 || isset($data['da_hoan'])) && $hoan <= $don->da_thu && ($hoan === 0 || $ma),
                    'Nhập số tiền đã hoàn (0 nếu không hoàn). Khoản hoàn phải có mã chứng từ và không vượt quá số tiền đã thu.');
                $thayDoi += [
                    'da_hoan' => $hoan, 'ma_hoan_tien' => $hoan > 0 ? $ma : null,
                    'ma_vao_rap' => null, 'huy_luc' => now(), 'huy_boi' => auth('staff')->id(),
                ];
                if ($don->da_thu > 0) {
                    $thongTinHoan = ' Đã hoàn '.number_format($hoan, 0, ',', '.').' đ.';
                }
            }
            $don->update($thayDoi);
            $service->emailKhachVangLai($don, 'Cập nhật đơn bao phòng', $don->trangThaiHienThi().'. '.($data['phan_hoi'] ?? '').$thongTinHoan);
        }, 3);

        return back()->with('thongbao', 'Đã cập nhật trạng thái đơn.');
    }

    public function thuNgan(Request $request)
    {
        $request->validate(['ma_don' => 'nullable|regex:/^BP-[A-Z0-9]{14}$/D']);
        $maDon = $request->query('ma_don');
        if ($maDon) {
            $dons = DatBaoPhong::with('phongChieu', 'thanhToans')->where('chi_nhanh_id', $this->chiNhanh())
                ->where('ma_don', $maDon)->paginate(15)->withQueryString();

            return view('staff.bao_phong.thu_ngan', compact('dons', 'maDon'));
        }
        $dons = DatBaoPhong::with(['phongChieu', 'thanhToans' => fn ($query) => $query->whereNull('da_thu_luc')])
            ->where('chi_nhanh_id', $this->chiNhanh())->whereNotNull('chap_nhan_luc')->where('bat_dau', '>', now())
            ->whereHas('thanhToans', fn ($query) => $query->whereNull('da_thu_luc')->whereNull('ma_online'))
            ->giuPhong()->orderBy('bat_dau')->paginate(15);

        return view('staff.bao_phong.thu_ngan', compact('dons', 'maDon'));
    }

    public function xacNhanThu(Request $request, DatBaoPhong $datBaoPhong, DatBaoPhongService $service)
    {
        $this->kiemTraChiNhanh($datBaoPhong);
        $data = $request->validate([
            'lenh_id' => 'required|integer',
            'phuong_thuc' => 'required|in:tien_mat,chuyen_khoan',
            'ma_giao_dich' => 'exclude_unless:phuong_thuc,chuyen_khoan|required|string|max:80',
        ]);
        $service->kiemTra((bool) $datBaoPhong->phong_chieu_id, 'Đơn chưa có phòng được duyệt.');
        DB::transaction(function () use ($datBaoPhong, $service, $data) {
            PhongChieu::whereKey($datBaoPhong->phong_chieu_id)->lockForUpdate()->firstOrFail();
            $don = DatBaoPhong::whereKey($datBaoPhong->id)->lockForUpdate()->firstOrFail();
            $lenh = $don->thanhToans()->whereKey($data['lenh_id'])->firstOrFail();
            $service->kiemTra($service->duocThu($don) && ! $lenh->da_thu_luc && ! $lenh->ma_online,
                'Lệnh đã xử lý, đã hết hạn hoặc đang chờ đối soát VNPAY.');
            $ma = $data['ma_giao_dich'] ?? null;
            if ($ma) {
                $service->kiemTra(! ThanhToanBaoPhong::where('phuong_thuc', 'chuyen_khoan')
                    ->where('ma_giao_dich', $ma)->exists(), 'Mã giao dịch đã được ghi nhận.');
            }
            $service->ghiNhanThu($don, $lenh, $data['phuong_thuc'], $ma, auth('staff')->id());
        }, 3);

        return back()->with('thongbao', 'Đã ghi nhận thanh toán và cấp biên lai.');
    }

    private function kiemTraChiNhanh(DatBaoPhong $don): void
    {
        abort_unless((int) $don->chi_nhanh_id === $this->chiNhanh(), 403);
    }

    private function chiNhanh(): int
    {
        $id = auth('staff')->user()->chi_nhanh_id;
        abort_unless($id, 403, 'Tài khoản chưa được phân công chi nhánh.');

        return (int) $id;
    }
}
