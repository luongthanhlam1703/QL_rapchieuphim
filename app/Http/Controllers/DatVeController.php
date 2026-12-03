<?php

namespace App\Http\Controllers;

use App\Mail\VeThanhToanThanhCongMail;
use App\Models\ComboDichVu;
use App\Models\Ghe;
use App\Models\SuatChieu;
use App\Models\ThanhToanOnline;
use App\Models\User;
use App\Models\Ve;
use App\Models\VeCombo;
use App\Models\VeGiamGia;
use App\Notifications\VeNotification;
use App\Services\GiamGiaService;
use App\Services\GiuGheService;
use App\Services\HuyVeService;
use App\Services\PaymentGatewayService;
use App\Services\SuatChieuKhaDungService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DatVeController extends Controller
{
    public function chonGhe(Request $request, SuatChieu $suatChieu)
    {
        app(HuyVeService::class)->chotHuyHetHan();
        app(GiuGheService::class)->huyVeQuaHan();

        if ($lyDo = app(SuatChieuKhaDungService::class)->lyDoKhongTheBanOnline($suatChieu)) {
            return $this->hienThiTrangKhoaBanVeOnline($suatChieu, $lyDo);
        }

        $suatChieu->load('phim', 'phongChieu.ghes', 'phongChieu.chiNhanh');
        $danhSachGhe = $suatChieu->phongChieu->ghes;
        $comboDichVus = ComboDichVu::where('con_ban', true)->orderBy('ten_combo')->get();
        $gheDaDat = $suatChieu->ves()
            ->where(function ($query): void {
                $query->where('trang_thai', 'da_thanh_toan')
                    ->orWhere(function ($query): void {
                        $query->where('trang_thai', 'cho_thanh_toan')
                            ->where(function ($query): void {
                                $query->where('nguon_dat', 'truc_tiep')
                                    ->orWhere('giu_den', '>', now());
                            });
                    });
            })
            ->pluck('ghe_id')
            ->toArray();

        $soChoTrong = $danhSachGhe->whereNotIn('id', $gheDaDat)
            ->sum(fn ($ghe) => $ghe->loai_ghe === 'doi' ? 2 : 1);

        if ($request->has('so_nguoi') && $soChoTrong > 0) {
            $request->validate(['so_nguoi' => ['required', 'integer', 'min:1', 'max:' . $soChoTrong]], [
                'so_nguoi.*' => 'Vui lòng chọn số người từ 1 đến ' . $soChoTrong . '.',
            ]);
        }
        $soNguoi = $request->has('so_nguoi') ? $request->integer('so_nguoi') : null;

        return view('dat_ve.chon_ghe', compact('suatChieu', 'danhSachGhe', 'gheDaDat', 'comboDichVus', 'soNguoi', 'soChoTrong'));
    }

    public function xacNhan(Request $request, SuatChieu $suatChieu)
    {
        app(HuyVeService::class)->chotHuyHetHan();
        app(GiuGheService::class)->huyVeQuaHan();

        if ($lyDo = app(SuatChieuKhaDungService::class)->lyDoKhongTheBanOnline($suatChieu)) {
            return back()->withErrors(['loi' => $lyDo]);
        }

        $request->validate([
            'so_nguoi' => 'required|integer|min:1',
            'ghe_ids' => 'required|array|min:1',
            'ghe_ids.*' => ['required', 'integer', 'distinct', Rule::exists('ghe', 'id')->where('phong_chieu_id', $suatChieu->phong_chieu_id)],
            'combo_so_luong' => 'nullable|array',
            'combo_so_luong.*' => 'nullable|integer|min:0|max:20',
        ], ['so_nguoi.*' => 'Vui lòng chọn số người trước khi chọn ghế.']);

        $soChoDaChon = Ghe::whereIn('id', $request->ghe_ids)->get()
            ->sum(fn ($ghe) => $ghe->loai_ghe === 'doi' ? 2 : 1);
        if ($soChoDaChon !== $request->integer('so_nguoi')) {
            return back()->withInput()->withErrors([
                'ghe_ids' => 'Vui lòng chọn đúng ' . $request->integer('so_nguoi') . ' chỗ ngồi. Ghế đôi tương ứng 2 người.',
            ]);
        }

        $comboSoLuong = collect($request->input('combo_so_luong', []))
            ->map(fn ($soLuong) => (int) $soLuong)
            ->filter(fn ($soLuong) => $soLuong > 0);
        $veList = [];

        try {
            DB::transaction(function () use ($request, $suatChieu, $comboSoLuong, &$veList) {
                foreach ($request->ghe_ids as $gheId) {
                    $daDat = Ve::where('suat_chieu_id', $suatChieu->id)
                        ->where('ghe_id', $gheId)
                        ->where(function ($query): void {
                            $query->where('trang_thai', 'da_thanh_toan')
                                ->orWhere(function ($query): void {
                                    $query->where('trang_thai', 'cho_thanh_toan')
                                        ->where(function ($query): void {
                                            $query->where('nguon_dat', 'truc_tiep')
                                                ->orWhere('giu_den', '>', now());
                                        });
                                });
                        })
                        ->lockForUpdate()
                        ->first();

                    if ($daDat) {
                        throw new \Exception('Ghế đã có người đặt trước, vui lòng chọn ghế khác.');
                    }

                    $ghe = Ghe::where('phong_chieu_id', $suatChieu->phong_chieu_id)->findOrFail($gheId);
                    $veList[] = Ve::create([
                        'user_id' => auth()->id(),
                        'guest_session_id' => auth()->check() ? null : $request->session()->getId(),
                        'suat_chieu_id' => $suatChieu->id,
                        'ghe_id' => $gheId,
                        'ma_ve' => strtoupper(Str::random(10)),
                        'tong_tien' => $this->tinhTienGhe($suatChieu, $ghe),
                        'trang_thai' => 'cho_thanh_toan',
                        'nguon_dat' => 'online',
                        'loai_khach' => auth()->check() ? 'khach_hang' : 'khach_vang_lai',
                        'giu_den' => now()->addMinutes(GiuGheService::SO_PHUT_GIU_GHE),
                        'da_soat_ve' => false,
                    ]);
                }

                $this->ganComboVaoVeDauTien($veList, $comboSoLuong);
                Ve::whereIn('id', collect($veList)->pluck('id'))->update([
                    'ma_dat_ve' => $this->maDonHang(collect($veList)),
                ]);
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                return back()->withInput()->withErrors(['loi' => 'Ghế vừa được giữ hoặc đã có người đặt. Vui lòng chọn ghế khác.']);
            }

            Log::warning('Không thể tạo đơn giữ ghế.', ['exception' => $e->getMessage()]);
            return back()->withInput()->withErrors(['loi' => 'Chưa thể giữ ghế. Vui lòng tải lại trang và chọn ghế còn trống.']);
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['loi' => $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
                ? 'Ghế không thuộc phòng chiếu này. Vui lòng chọn lại.' : $e->getMessage()]);
        }

        if ($veList && auth()->check()) {
            auth()->user()->notify(new VeNotification(
                'Đã tạo đơn đặt vé',
                'Đơn vé của bạn đang chờ thanh toán.',
                $veList[0],
                'dat_ve'
            ));
        } elseif ($veList) {
            $request->session()->put('guest_ve_ids', collect($request->session()->get('guest_ve_ids', []))
                ->merge(collect($veList)->pluck('id'))
                ->unique()
                ->values()
                ->all());
        }

        return redirect()->route('datve.thanhtoan', [
            'ids' => collect($veList)->pluck('id')->implode(','),
        ]);
    }

    public function thanhToan(Request $request)
    {
        app(HuyVeService::class)->chotHuyHetHan(auth()->id());
        app(GiuGheService::class)->huyVeQuaHan(auth()->id());

        $veList = $this->layVeTheoIds($request->query('ids'));

        if ($veList->isEmpty()) {
            return $this->redirectKhongTimThayDon();
        }

        if ($veList->every(fn ($ve) => $ve->trang_thai === 'da_thanh_toan')) {
            return redirect()->route('datve.thanhcong', ['ids' => $veList->pluck('id')->implode(',')]);
        }

        if ($veList->contains(fn ($ve) => $ve->trang_thai !== 'cho_thanh_toan') || $veList->pluck('suat_chieu_id')->unique()->count() !== 1) {
            return redirect()->route('lichchieu.danh_sach')->withErrors(['loi' => 'Đơn không còn hiệu lực hoặc gồm nhiều suất chiếu. Vui lòng chọn lại ghế cho một suất chiếu.']);
        }

        if ($lyDo = $this->lyDoKhoaOnlineChoDon($veList)) {
            $this->huyGiuGheOnline($veList);

            return redirect('/')->withErrors(['loi' => $lyDo]);
        }

        $tongTienGoc = (int) $veList->sum('tong_tien');
        $maGiamGia = strtoupper(trim((string) $request->query('ma_giam_gia', '')));
        $ketQuaGiamGia = app(GiamGiaService::class)->tinhTongGiamGia(auth()->user(), $maGiamGia, $tongTienGoc);
        $tongTien = max(0, $tongTienGoc - $ketQuaGiamGia['tien_giam']);
        $maGiamGiaKhaDung = $this->maGiamGiaKhaDung($tongTienGoc);
        $maDonHang = $this->maDonHang($veList);
        $noiDungThanhToan = $maDonHang . ' ' . (auth()->user()?->email ?? $veList->first()->khach_email ?? 'khach-vang-lai');

        return view('dat_ve.thanh_toan', compact('veList', 'tongTien', 'tongTienGoc', 'maDonHang', 'noiDungThanhToan', 'maGiamGia', 'ketQuaGiamGia', 'maGiamGiaKhaDung'));
    }

    public function xacNhanThanhToan(Request $request, PaymentGatewayService $paymentGateway)
    {
        app(HuyVeService::class)->chotHuyHetHan(auth()->id());
        app(GiuGheService::class)->huyVeQuaHan(auth()->id());

        $request->validate([
            'ids' => 'required|string',
            'payment_method' => 'required|in:vnpay',
            'ma_giam_gia' => 'nullable|string|max:60',
            'khach_ten' => auth()->check() ? 'nullable|string|max:120' : 'required|string|max:120',
            'khach_email' => auth()->check() ? 'nullable|email|max:190' : 'required|email|max:190',
            'khach_so_dien_thoai' => auth()->check() ? 'nullable|string|max:30' : 'required|string|max:30',
        ]);

        $veList = $this->layVeTheoIds($request->input('ids'));

        if ($veList->isEmpty()) {
            return $this->redirectKhongTimThayDon();
        }

        if ($veList->pluck('suat_chieu_id')->unique()->count() !== 1) {
            return redirect()->route('lichchieu.danh_sach')->withErrors(['loi' => 'Vui lòng thanh toán riêng từng suất chiếu.']);
        }

        if ($lyDo = $this->lyDoKhoaOnlineChoDon($veList)) {
            $this->huyGiuGheOnline($veList);

            return redirect('/')->withErrors(['loi' => $lyDo]);
        }

        if ($veList->contains(fn ($ve) => $ve->trang_thai !== 'cho_thanh_toan' || ($ve->nguon_dat === 'online' && $ve->giu_den && $ve->giu_den->lte(now())))) {
            return redirect('/')->withErrors(['loi' => 'Đơn giữ ghế đã quá hạn. Vui lòng chọn ghế lại.']);
        }

        $tongTienGoc = (int) $veList->sum('tong_tien');
        $maGiamGia = strtoupper(trim((string) $request->input('ma_giam_gia', '')));
        $ketQuaGiamGia = app(GiamGiaService::class)->tinhTongGiamGia(auth()->user(), $maGiamGia, $tongTienGoc);
        $tongTienSauGiam = max(0, $tongTienGoc - $ketQuaGiamGia['tien_giam']);

        if ($ketQuaGiamGia['loi']) {
            return redirect()->route('datve.thanhtoan', [
                'ids' => $request->input('ids'),
                'ma_giam_gia' => $maGiamGia,
            ])->withErrors(['ma_giam_gia' => $ketQuaGiamGia['loi']]);
        }

        $thongTinKhach = [
            'khach_ten' => auth()->check() ? auth()->user()->name : trim((string) $request->input('khach_ten')),
            'khach_email' => auth()->check() ? auth()->user()->email : trim((string) $request->input('khach_email')),
            'khach_so_dien_thoai' => auth()->check() ? auth()->user()->so_dien_thoai : trim((string) $request->input('khach_so_dien_thoai')),
        ];

        if (! auth()->check()) {
            Ve::whereIn('id', $veList->pluck('id'))
                ->whereNull('user_id')
                ->where('guest_session_id', $request->session()->getId())
                ->update($thongTinKhach);
        }

        $hanThanhToan = now()->addMinutes($this->soPhutHetHanThanhToan());
        Ve::whereIn('id', $veList->pluck('id'))
            ->where('trang_thai', 'cho_thanh_toan')
            ->where('nguon_dat', 'online')
            ->update(['giu_den' => $hanThanhToan]);

        $donThanhToan = ThanhToanOnline::updateOrCreate([
            'ma_don' => $this->maDonHang($veList),
        ], [
            'user_id' => auth()->id(),
            'guest_session_id' => auth()->check() ? null : $request->session()->getId(),
            ...$thongTinKhach,
            'cong_thanh_toan' => $request->payment_method,
            've_ids' => $veList->pluck('id')->values()->all(),
            'tong_tien' => $tongTienSauGiam,
            'ma_giam_gia' => $ketQuaGiamGia['ma'] ?: null,
            'tong_tien_goc' => $tongTienGoc,
            'tien_giam' => $ketQuaGiamGia['tien_giam'],
            'trang_thai' => 'cho_thanh_toan',
        ]);

        $this->capNhatThongTinBillOnline($donThanhToan, 'cho_thanh_toan');

        return redirect()->away($paymentGateway->taoUrlThanhToan($donThanhToan));
    }

    public function congThanhToanTest(ThanhToanOnline $donThanhToan)
    {
        abort_if(config('services.vnpay.enabled'), 404);

        if (! $this->coQuyenXemDonThanhToan($donThanhToan)) {
            abort(403);
        }

        $veList = $this->layVeTheoIds(implode(',', $donThanhToan->ve_ids));
        $tongTien = $donThanhToan->tong_tien;
        $maDonHang = $donThanhToan->ma_don;
        $gateway = $donThanhToan->cong_thanh_toan;
        $qrPayload = strtoupper($gateway) . ' TEST|' . $maDonHang . '|' . $tongTien . '|' . ($donThanhToan->khach_email ?? auth()->user()?->email ?? 'guest');

        return view('dat_ve.payment_test', compact('donThanhToan', 'veList', 'tongTien', 'maDonHang', 'gateway', 'qrPayload'));
    }

    public function ketQuaThanhToan(Request $request, string $gateway, PaymentGatewayService $paymentGateway)
    {
        $maDon = match ($gateway) {
            'vnpay' => null,
            default => null,
        };

        $donThanhToan = $gateway === 'vnpay'
            ? ThanhToanOnline::where('du_lieu_gui->vnp_TxnRef', $request->query('vnp_TxnRef'))->first()
            : ThanhToanOnline::where('ma_don', $maDon)->first();
        if (! $donThanhToan || ! $this->coQuyenXemDonThanhToan($donThanhToan)) {
            return $this->redirectKhongTimThayDon();
        }

        if (in_array($donThanhToan->trang_thai, ['da_thanh_toan', 'thanh_cong'], true)) {
            return redirect()->route('datve.thanhcong', ['ids' => implode(',', $donThanhToan->ve_ids)]);
        }

        if ($gateway !== 'vnpay' || ! $paymentGateway->xacThucVnpay($request->query())) {
            return redirect()->route('datve.thanhtoan', ['ids' => implode(',', $donThanhToan->ve_ids)])
                ->withErrors(['loi' => 'Không thể xác minh kết quả thanh toán. Vui lòng kiểm tra lại đơn.']);
        }

        $hopLe = match ($gateway) {
            'vnpay' => $request->query('vnp_ResponseCode') === '00'
                && (int) $request->query('vnp_Amount') === (int) $donThanhToan->tong_tien * 100,
            default => false,
        };

        if (! $hopLe) {
            $donThanhToan->update(['trang_thai' => 'that_bai', 'du_lieu_nhan' => $request->query()]);
            return redirect()->route('datve.thanhtoan', ['ids' => implode(',', $donThanhToan->ve_ids)])
                ->withErrors(['loi' => 'Thanh toán chưa thành công hoặc chữ ký không hợp lệ.']);
        }

        return $this->hoanTatDonThanhToan($donThanhToan, $request->query());
    }

    public function ipnThanhToan(Request $request, string $gateway, PaymentGatewayService $paymentGateway)
    {
        $duLieu = $request->query() ?: $request->all();
        $maThamChieu = $duLieu['vnp_TxnRef'] ?? null;
        if ($gateway === 'vnpay' && is_string($maThamChieu) && preg_match('/^BPR[A-Z0-9]{26}$/D', $maThamChieu)) {
            return app(BaoPhongPaymentController::class)->ipn($duLieu, $paymentGateway, app(\App\Services\DatBaoPhongService::class));
        }
        $maDon = match ($gateway) {
            'vnpay' => null,
            default => null,
        };

        $donThanhToan = $gateway === 'vnpay'
            ? ThanhToanOnline::where('du_lieu_gui->vnp_TxnRef', $duLieu['vnp_TxnRef'] ?? null)->first()
            : ThanhToanOnline::where('ma_don', $maDon)->first();
        if (! $donThanhToan) {
            return $gateway === 'vnpay'
                ? response()->json(['RspCode' => '01', 'Message' => 'Order not found'])
                : response()->json(['message' => 'order_not_found'], 404);
        }

        if ($gateway === 'vnpay' && ! $paymentGateway->xacThucVnpay($duLieu)) {
            return response()->json(['RspCode' => '97', 'Message' => 'Invalid signature']);
        }

        if ($gateway === 'vnpay' && (int) ($duLieu['vnp_Amount'] ?? 0) !== (int) $donThanhToan->tong_tien * 100) {
            return response()->json(['RspCode' => '04', 'Message' => 'Invalid amount']);
        }

        if (in_array($donThanhToan->trang_thai, ['da_thanh_toan', 'thanh_cong'], true)) {
            return response()->json(['RspCode' => '00', 'Message' => 'Confirm success']);
        }

        $thanhCong = match ($gateway) {
            'vnpay' => ($duLieu['vnp_ResponseCode'] ?? null) === '00',
            default => false,
        };

        if (! $thanhCong) {
            $donThanhToan->update(['trang_thai' => 'that_bai', 'du_lieu_nhan' => $duLieu]);
            return $gateway === 'vnpay'
                ? response()->json(['RspCode' => '00', 'Message' => 'Confirm success'])
                : response()->json(['message' => 'payment_failed']);
        }

        try {
            $this->capNhatDonThanhToanThanhCong($donThanhToan, $duLieu);
        } catch (\RuntimeException $e) {
            return response()->json(['RspCode' => '02', 'Message' => 'Order cannot be completed']);
        }

        return $gateway === 'vnpay'
            ? response()->json(['RspCode' => '00', 'Message' => 'Confirm success'])
            : response()->json(['message' => 'success']);
    }

    public function hoanTatThanhToan(Request $request, ThanhToanOnline $donThanhToan)
    {
        abort_if(config('services.vnpay.enabled'), 404);

        $request->validate([
            'payment_test_method' => 'required|in:vnpay_qr,vnpay_atm,vnpay_intl,vnpay_app',
            'test_otp' => 'required|string',
        ]);

        if (! $this->coQuyenXemDonThanhToan($donThanhToan)) {
            abort(403);
        }

        if ($request->test_otp !== '123456') {
            return back()
                ->withInput()
                ->withErrors(['test_otp' => 'Mã xác nhận test không đúng. Dùng mã 123456 để mô phỏng thanh toán thành công.']);
        }

        return $this->hoanTatDonThanhToan($donThanhToan, [
            'test_method' => $request->payment_test_method,
            'test_otp' => $request->test_otp,
            'test_paid_at' => now()->toDateTimeString(),
        ]);
    }

    public function thanhCong(Request $request)
    {
        $veList = $this->layVeTheoIds($request->query('ids'))
            ->where('trang_thai', 'da_thanh_toan')
            ->values();

        $donThanhToan = null;
        if ($veList->isNotEmpty()) {
            $donThanhToan = ThanhToanOnline::whereIn('trang_thai', ['da_thanh_toan', 'thanh_cong'])
                ->whereJsonContains('ve_ids', $veList->first()->id)
                ->latest()
                ->first();
        }

        return view('dat_ve.thanh_cong', compact('veList', 'donThanhToan'));
    }

    public function danhSachVe(Request $request)
    {
        $trangThai = $request->validate([
            'trang_thai' => 'nullable|in:da_thanh_toan,cho_thanh_toan,da_huy,hoan_tien',
        ])['trang_thai'] ?? '';
        app(HuyVeService::class)->chotHuyHetHan(auth()->id());
        app(GiuGheService::class)->huyVeQuaHan(auth()->id());

        $query = Ve::where('user_id', auth()->id());
        $theoVe = fn ($q) => $q->selectRaw("COALESCE(MAX(CASE WHEN trang_thai = 'da_thanh_toan' THEN id END), MAX(id))")
            ->groupBy('suat_chieu_id', 'nguon_dat', 'ma_dat_ve')
            ->groupByRaw("CASE WHEN nguon_dat = 'online' AND NULLIF(ma_dat_ve, '') IS NOT NULL THEN NULL ELSE id END");
        $tongSoVe = Ve::whereIn('id', $theoVe(clone $query))->count();
        if ($trangThai === 'hoan_tien') {
            $query->where(fn ($q) => $q->whereHas('phieuHoanTien')->orWhereHas('hoanTien'))
                ->with('hoanTien:id,ve_id,so_tien');
        } elseif ($trangThai !== '') {
            $query->where('trang_thai', $trangThai);
        }

        if ($trangThai !== 'hoan_tien') {
            $query = Ve::whereIn('id', $theoVe($query));
        }
        $veList = $query->with('suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe', 'phieuHoanTien', 'phieuHoanTienNhom')
            ->latest()
            ->orderByDesc('id')
            ->paginate(5)->withQueryString();

        $veChoThanhToanTheoDon = Ve::where('user_id', auth()->id())
            ->where('trang_thai', 'cho_thanh_toan')
            ->get(['id', 'ma_dat_ve', 'ma_ve'])
            ->groupBy(fn ($ve) => $ve->ma_dat_ve ?: $ve->ma_ve ?: 'VE' . $ve->id)
            ->map(fn ($ves) => $ves->pluck('id')->implode(','));

        return view('dat_ve.danh_sach_ve', compact('veList', 'veChoThanhToanTheoDon', 'tongSoVe', 'trangThai'));
    }

    public function chiTietVe(Ve $ve, HuyVeService $service)
    {
        if ($ve->user_id !== auth()->id()) {
            abort(403);
        }

        $service->chotHuyHetHan(auth()->id());
        app(GiuGheService::class)->huyVeQuaHan(auth()->id());
        $ve->refresh();
        $ve->load('user', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe', 'veCombos.comboDichVu', 'phieuHoanTien', 'phieuHoanTienNhom', 'hoanTien');
        $idsThanhToan = $ve->ma_dat_ve
            ? Ve::where('user_id', auth()->id())->where('ma_dat_ve', $ve->ma_dat_ve)->where('trang_thai', 'cho_thanh_toan')->pluck('id')->implode(',')
            : (string) $ve->id;

        $veConHieuLuc = $ve->nguon_dat === 'online' && $ve->trang_thai === 'da_huy'
            ? $service->veConHieuLucCungDon($ve)
            : null;

        return view('dat_ve.chi_tiet_ve', compact('ve', 'idsThanhToan', 'veConHieuLuc'));
    }

    public function huyVe(Request $request, Ve $ve, HuyVeService $service)
    {
        abort_unless($ve->user_id === auth()->id(), 403);
        if ($ve->trang_thai === 'cho_thanh_toan') {
            return $this->huyGiuChoCuaKhach($ve);
        }
        if ($loi = $service->lyDoKhongTheYeuCau($ve)) {
            return back()->withErrors(['loi' => $loi]);
        }
        $data = $request->validateWithBag('traVe', [
            'ly_do' => ['nullable', 'array', 'max:4', 'required_without:ly_do_khac'],
            'ly_do.*' => ['string', 'distinct', Rule::in(array_keys(HuyVeService::LY_DO))],
            'ly_do_khac' => ['nullable', 'string', 'max:300'],
            'anh_minh_chung' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'ly_do.required_without' => 'Vui lòng chọn hoặc nhập ít nhất một lý do.',
            'ly_do.*.in' => 'Vui lòng chọn lý do trong danh sách.',
            'ly_do_khac.max' => 'Lý do khác tối đa 300 ký tự.',
            'anh_minh_chung.image' => 'Tệp đính kèm phải là hình ảnh.',
            'anh_minh_chung.mimes' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.',
            'anh_minh_chung.max' => 'Ảnh đính kèm tối đa 5 MB.',
        ]);
        $lyDo = array_map(fn ($ma) => HuyVeService::LY_DO[$ma], $data['ly_do'] ?? []);
        if (isset($data['ly_do_khac'])) {
            $lyDo[] = 'Khác: '.$data['ly_do_khac'];
        }
        $anh = $request->file('anh_minh_chung')?->store('tra-ve', 'local');
        if ($anh === false) {
            return back()->withErrors(['anh_minh_chung' => 'Chưa lưu được ảnh, vui lòng thử lại.'], 'traVe')->withInput();
        }
        try {
            $service->yeuCauHuy($ve, $request->user(), implode('; ', $lyDo), $anh);
        } catch (\Throwable $loi) {
            if ($anh) {
                Storage::disk('local')->delete($anh);
            }
            throw $loi;
        }

        return redirect()->route('datve.chitietve', $ve);
    }

    public function giuVe(Ve $ve, HuyVeService $service)
    {
        abort_unless($ve->user_id === auth()->id(), 403);
        $redirect = redirect()->route('datve.chitietve', $ve);

        return $service->giuVe($ve) ? $redirect->with('thongbao', 'Đã giữ vé.')
            : $redirect->withErrors(['loi' => 'Yêu cầu giữ vé đã hết hạn hoặc vé đã đổi trạng thái.']);
    }

    public function xacNhanHuy(Ve $ve, HuyVeService $service)
    {
        abort_unless($ve->user_id === auth()->id(), 403);
        $redirect = redirect()->route('datve.chitietve', $ve);

        return $service->xacNhanHuyNgay($ve) ? $redirect->with('thongbao', 'Đã hủy vé và tạo phiếu hoàn tiền.')
            : $redirect->withErrors(['loi' => 'Vé đã được soát hoặc yêu cầu hủy không còn hiệu lực.']);
    }

    public function trangThaiHuy(Ve $ve, HuyVeService $service)
    {
        abort_unless($ve->user_id === auth()->id(), 403);
        $service->chotHuyHetHan(auth()->id(), $ve->id);
        $ve->refresh();

        return response()->json([
            'trang_thai' => $ve->trang_thai === 'da_huy' ? 'da_huy' : ($ve->huy_cho_xac_nhan_den ? 'cho_huy' : 'binh_thuong'),
            'giay_con_lai' => $ve->giayChoHuyConLai(),
        ])->header('Cache-Control', 'no-store');
    }

    private function huyGiuChoCuaKhach(Ve $ve)
    {
        if ($ve->da_soat_ve) {
            return back()->withErrors(['loi' => 'Vé đã được soát vào rạp, không thể hủy.']);
        }

        $thoiGianChieu = Carbon::parse(Carbon::parse($ve->suatChieu->ngay_chieu)->format('Y-m-d') . ' ' . $ve->suatChieu->gio_bat_dau);
        if (now()->diffInHours($thoiGianChieu, false) < 2) {
            return back()->withErrors(['loi' => 'Không thể hủy vé trong vòng 2 tiếng trước giờ chiếu.']);
        }

        $daHuy = Ve::whereKey($ve->id)
            ->where('trang_thai', 'cho_thanh_toan')
            ->where('da_soat_ve', false)
            ->update([
            'trang_thai' => 'da_huy',
            'ly_do_huy' => 'Khách hàng hủy vé.',
            'huy_boi' => 'Khách hàng',
            'huy_luc' => now(),
        ]);

        if (! $daHuy) {
            return back()->withErrors(['loi' => 'Vé đã được sử dụng hoặc trạng thái đã thay đổi. Vui lòng tải lại trang.']);
        }
        auth()->user()->notify(new VeNotification(
            'Đã hủy vé',
            'Vé ' . $ve->ma_ve . ' đã được hủy thành công.',
            $ve,
            'huy_ve'
        ));

        return redirect()->route('datve.danhsachve')->with('thongbao', 'Hủy vé thành công.');
    }

    private function ganComboVaoVeDauTien(array $veList, $comboSoLuong): void
    {
        if ($comboSoLuong->isEmpty() || empty($veList)) {
            return;
        }

        $veGanCombo = $veList[0];
        $comboTongTien = 0;
        $combos = ComboDichVu::whereIn('id', $comboSoLuong->keys())
            ->where('con_ban', true)
            ->get()
            ->keyBy('id');

        foreach ($comboSoLuong as $comboId => $soLuong) {
            if (! $combos->has($comboId)) {
                continue;
            }

            $combo = $combos->get($comboId);
            $comboTongTien += $combo->gia * $soLuong;

            VeCombo::create([
                've_id' => $veGanCombo->id,
                'combo_dich_vu_id' => $combo->id,
                'so_luong' => $soLuong,
                'don_gia' => $combo->gia,
            ]);
        }

        if ($comboTongTien > 0) {
            $veGanCombo->update(['tong_tien' => $veGanCombo->tong_tien + $comboTongTien]);
        }
    }

    private function tinhTienGhe(SuatChieu $suatChieu, Ghe $ghe): int
    {
        if ($ghe->loai_ghe === 'doi') {
            return (int) ($suatChieu->gia_ve_doi ?: ((int) $suatChieu->gia_ve_goc * 2)) + (int) $ghe->gia_them;
        }

        return (int) $suatChieu->gia_ve_goc + (int) $ghe->gia_them;
    }

    private function hoanTatDonThanhToan(ThanhToanOnline $donThanhToan, array $duLieuNhan)
    {
        try {
            $this->capNhatDonThanhToanThanhCong($donThanhToan, $duLieuNhan);
        } catch (\RuntimeException $e) {
            return redirect()->route('datve.thanhtoan', ['ids' => implode(',', $donThanhToan->ve_ids)])
                ->withErrors(['loi' => $e->getMessage()]);
        }

        return redirect()->route('datve.thanhcong', [
            'ids' => implode(',', $donThanhToan->ve_ids),
        ]);
    }

    private function capNhatDonThanhToanThanhCong(ThanhToanOnline $donThanhToan, array $duLieuNhan): void
    {
        $veListGuiMail = null;
        $loiThanhToan = null;

        DB::transaction(function () use ($donThanhToan, $duLieuNhan, &$veListGuiMail, &$loiThanhToan) {
            $donThanhToan = ThanhToanOnline::whereKey($donThanhToan->id)->lockForUpdate()->firstOrFail();

            if (in_array($donThanhToan->trang_thai, ['da_thanh_toan', 'thanh_cong'], true)) {
                return;
            }

            $veList = Ve::whereIn('id', $donThanhToan->ve_ids)
                ->when($donThanhToan->user_id, fn ($query) => $query->where('user_id', $donThanhToan->user_id))
                ->when(! $donThanhToan->user_id, fn ($query) => $query->whereNull('user_id')->where('guest_session_id', $donThanhToan->guest_session_id))
                ->where('trang_thai', 'cho_thanh_toan')
                ->lockForUpdate()
                ->get();

            foreach ($veList as $ve) {
                $daCoNguoiThanhToan = Ve::where('suat_chieu_id', $ve->suat_chieu_id)
                    ->where('ghe_id', $ve->ghe_id)
                    ->where('id', '!=', $ve->id)
                    ->where(function ($query) {
                        $query->where('trang_thai', 'da_thanh_toan')
                            ->orWhere(function ($query) {
                                $query->where('trang_thai', 'cho_thanh_toan')
                                    ->where('nguon_dat', 'truc_tiep');
                            });
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($daCoNguoiThanhToan) {
                    $donThanhToan->update([
                        'trang_thai' => 'that_bai',
                        'du_lieu_nhan' => [
                            ...$duLieuNhan,
                            'loi_noi_bo' => 'seat_already_paid',
                        ],
                    ]);

                    $loiThanhToan = 'Ghế đã có người thanh toán trước. Vui lòng liên hệ hỗ trợ nếu tài khoản đã bị trừ tiền.';
                    return;
                }
            }

            if ($veList->count() !== count(array_unique($donThanhToan->ve_ids)) || $veList->contains(fn ($ve) => $ve->nguon_dat === 'online' && $ve->giu_den && $ve->giu_den->lte(now()))) {
                Ve::whereIn('id', $donThanhToan->ve_ids)
                    ->when($donThanhToan->user_id, fn ($query) => $query->where('user_id', $donThanhToan->user_id))
                    ->when(! $donThanhToan->user_id, fn ($query) => $query->whereNull('user_id')->where('guest_session_id', $donThanhToan->guest_session_id))
                    ->where('trang_thai', 'cho_thanh_toan')
                    ->where('nguon_dat', 'online')
                    ->update(['trang_thai' => 'da_huy']);

                $donThanhToan->update([
                    'trang_thai' => 'qua_han',
                    'du_lieu_nhan' => [
                        ...$duLieuNhan,
                        'loi_noi_bo' => 'payment_hold_expired',
                    ],
                ]);

                if ($donThanhToan->user && $veList->first()) {
                    $donThanhToan->user->notify(new VeNotification(
                        'Đơn đặt vé đã quá hạn',
                        'Đơn vé chưa thanh toán trong ' . GiuGheService::SO_PHUT_GIU_GHE . ' phút nên đã được hủy, ghế đã được mở lại.',
                        $veList->first(),
                        'huy_giu_ghe'
                    ));
                }

                $loiThanhToan = 'Đơn giữ ghế đã quá hạn hoặc vé không còn hiệu lực. Vui lòng liên hệ hỗ trợ nếu tài khoản đã bị trừ tiền.';
                return;
            }

            Ve::whereIn('id', $donThanhToan->ve_ids)
                ->when($donThanhToan->user_id, fn ($query) => $query->where('user_id', $donThanhToan->user_id))
                ->when(! $donThanhToan->user_id, fn ($query) => $query->whereNull('user_id')->where('guest_session_id', $donThanhToan->guest_session_id))
                ->where('trang_thai', 'cho_thanh_toan')
                ->update(['trang_thai' => 'da_thanh_toan']);

            $tongTienVuaThanhToan = (int) $donThanhToan->tong_tien;
            $khach = $donThanhToan->user_id ? User::whereKey($donThanhToan->user_id)->lockForUpdate()->first() : null;
            if ($tongTienVuaThanhToan > 0 && $khach) {
                $khach->congChiTieu($tongTienVuaThanhToan);
                $khach->notify(new VeNotification(
                    'Thanh toán vé thành công',
                    'Đơn ' . $donThanhToan->ma_don . ' đã thanh toán ' . number_format((int) $tongTienVuaThanhToan, 0, ',', '.') . ' đ.',
                    $veList->first(),
                    'thanh_toan'
                ));
            }

            if ($donThanhToan->ma_giam_gia) {
                VeGiamGia::where('ma_giam_gia', $donThanhToan->ma_giam_gia)
                    ->increment('so_luong_da_dung');
            }

            $donThanhToan->update([
                'trang_thai' => 'da_thanh_toan',
                'du_lieu_nhan' => $duLieuNhan,
                'thanh_toan_luc' => now(),
            ]);

            $veListGuiMail = Ve::with('suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe', 'veCombos.comboDichVu')
                ->whereIn('id', $donThanhToan->ve_ids)
                ->get();
        });

        if ($loiThanhToan) {
            throw new \RuntimeException($loiThanhToan);
        }

        if ($veListGuiMail && $veListGuiMail->isNotEmpty()) {
            $donThanhToan = $donThanhToan->fresh();
            $this->capNhatThongTinBillOnline($donThanhToan, 'da_thanh_toan');
            $this->guiEmailVeThanhCong($donThanhToan, $veListGuiMail);
        }
    }

    private function capNhatThongTinBillOnline(ThanhToanOnline $donThanhToan, string $trangThaiThanhToan): void
    {
        $donThanhToan->loadMissing('user');

        $veList = Ve::with('suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe', 'veCombos.comboDichVu')
            ->whereIn('id', $donThanhToan->ve_ids ?? [])
            ->get();

        if ($veList->isEmpty()) {
            return;
        }

        $veDauTien = $veList->first();
        $suatChieu = $veDauTien->suatChieu;
        $phongChieu = $suatChieu?->phongChieu;
        $chiNhanh = $phongChieu?->chiNhanh;
        $comboLines = $veList->flatMap(fn ($ve) => $ve->veCombos ?? collect());
        $tongCombo = (int) $comboLines->sum(fn ($veCombo) => (int) $veCombo->don_gia * (int) $veCombo->so_luong);
        $tongGoc = (int) ($donThanhToan->tong_tien_goc ?: $veList->sum('tong_tien'));
        $tienGiam = (int) ($donThanhToan->tien_giam ?? 0);
        $tongTien = (int) $donThanhToan->tong_tien;

        Ve::whereIn('id', $veList->pluck('id'))->update([
            'ma_dat_ve' => $donThanhToan->ma_don,
            'loai_khach' => $donThanhToan->user_id ? 'khach_hang' : 'khach_vang_lai',
            'khach_ten' => $donThanhToan->khach_ten ?: $donThanhToan->user?->name,
            'khach_email' => $donThanhToan->khach_email ?: $donThanhToan->user?->email,
            'khach_so_dien_thoai' => $donThanhToan->khach_so_dien_thoai ?: $donThanhToan->user?->so_dien_thoai,
            'bill_ten_rap' => $chiNhanh?->ten_chi_nhanh,
            'bill_dia_chi_rap' => $chiNhanh?->dia_chi,
            'bill_hotline_rap' => $chiNhanh?->so_dien_thoai,
            'bill_ten_khach' => $donThanhToan->khach_ten ?: $donThanhToan->user?->name,
            'bill_email' => $donThanhToan->khach_email ?: $donThanhToan->user?->email,
            'bill_sdt' => $donThanhToan->khach_so_dien_thoai ?: $donThanhToan->user?->so_dien_thoai,
            'bill_ten_phim' => $suatChieu?->phim?->ten_phim,
            'bill_ngay_chieu' => $suatChieu?->ngay_chieu,
            'bill_gio_chieu' => $suatChieu?->gio_bat_dau,
            'bill_phong_chieu' => $phongChieu?->ten_phong,
            'bill_ghe_ngoi' => $veList->pluck('ghe.ky_hieu_ghe')->filter()->join(', '),
            'bill_loai_ve' => ($suatChieu?->dinh_dang ?: '2D') . ' - 1 vé',
            'bill_tien_ve' => max(0, $tongGoc - $tongCombo),
            'bill_tien_combo' => $tongCombo,
            'bill_tien_giam' => $tienGiam,
            'bill_tong_tien' => $tongTien,
            'bill_phuong_thuc' => strtoupper($donThanhToan->cong_thanh_toan) . ' / The ngan hang',
            'bill_trang_thai_thanh_toan' => $trangThaiThanhToan === 'da_thanh_toan' ? 'Đã thanh toán' : 'Chờ thanh toán',
            'bill_ngay_giao_dich' => $donThanhToan->thanh_toan_luc ?: ($trangThaiThanhToan === 'da_thanh_toan' ? now() : null),
        ]);
    }

    private function guiEmailVeThanhCong(ThanhToanOnline $donThanhToan, $veList): void
    {
        $emailNhanVe = $donThanhToan->khach_email ?: $donThanhToan->user?->email;

        if (! $emailNhanVe) {
            return;
        }

        try {
            Mail::to($emailNhanVe)->send(new VeThanhToanThanhCongMail($donThanhToan, $veList));
        } catch (\Throwable $e) {
            Log::error('Khong the gui email ve thanh cong.', [
                'don_thanh_toan_id' => $donThanhToan->id,
                'ma_don' => $donThanhToan->ma_don,
                'email' => $emailNhanVe,
                'loi' => $e->getMessage(),
            ]);
        }
    }

    private function layVeTheoIds(?string $ids)
    {
        $veIds = collect(explode(',', (string) $ids))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($veIds->isEmpty()) {
            return collect();
        }

        return Ve::with('suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe', 'veCombos.comboDichVu')
            ->when(auth()->check(), fn ($query) => $query->where('user_id', auth()->id()))
            ->when(! auth()->check(), function ($query): void {
                $query->whereNull('user_id')
                    ->where('guest_session_id', request()->session()->getId())
                    ->whereIn('id', request()->session()->get('guest_ve_ids', []));
            })
            ->whereIn('id', $veIds)
            ->get();
    }

    private function coQuyenXemDonThanhToan(ThanhToanOnline $donThanhToan): bool
    {
        if (auth()->check()) {
            return (int) $donThanhToan->user_id === auth()->id();
        }

        return $donThanhToan->user_id === null
            && $donThanhToan->guest_session_id === request()->session()->getId();
    }

    private function redirectKhongTimThayDon()
    {
        return auth()->check()
            ? redirect()->route('datve.danhsachve')->withErrors(['loi' => 'Không tìm thấy đơn thanh toán.'])
            : redirect('/')->withErrors(['loi' => 'Không tìm thấy đơn thanh toán.']);
    }

    private function lyDoKhoaOnlineChoDon($veList): ?string
    {
        $veBiKhoa = $veList->first(function ($ve): bool {
            return $ve->nguon_dat === 'online'
                && app(SuatChieuKhaDungService::class)->lyDoKhongTheBanOnline($ve->suatChieu);
        });

        if (! $veBiKhoa) {
            return null;
        }

        return app(SuatChieuKhaDungService::class)->lyDoKhongTheBanOnline($veBiKhoa->suatChieu);
    }

    private function huyGiuGheOnline($veList): void
    {
        Ve::whereIn('id', $veList->pluck('id'))
            ->where('nguon_dat', 'online')
            ->where('trang_thai', 'cho_thanh_toan')
            ->update(['trang_thai' => 'da_huy']);
    }

    private function hienThiTrangKhoaBanVeOnline(SuatChieu $suatChieu, string $lyDo)
    {
        $suatChieu->loadMissing('phim', 'phongChieu.chiNhanh');
        $urlQuayLai = url()->previous() && url()->previous() !== url()->current()
            ? url()->previous()
            : route('lichchieu.danh_sach');

        return response()
            ->view('dat_ve.ngung_ban_online', compact('suatChieu', 'lyDo', 'urlQuayLai'))
            ->setStatusCode(423);
    }

    private function maDonHang($veList): string
    {
        return 'CV' . str_pad($veList->first()->id, 6, '0', STR_PAD_LEFT);
    }

    private function soPhutHetHanThanhToan(): int
    {
        return max(GiuGheService::SO_PHUT_GIU_GHE, (int) config('services.vnpay.expire_minutes', 15));
    }

    private function maGiamGiaKhaDung(int $tongTienGoc)
    {
        return VeGiamGia::where('dang_hoat_dong', true)
            ->choKhachHang(auth()->user(), 'online')
            ->where('don_hang_toi_thieu', '<=', $tongTienGoc)
            ->where(function ($query): void {
                $query->whereNull('bat_dau_luc')
                    ->orWhere('bat_dau_luc', '<=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('ket_thuc_luc')
                    ->orWhere('ket_thuc_luc', '>=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('so_luong')
                    ->orWhereColumn('so_luong_da_dung', '<', 'so_luong');
            })
            ->orderByDesc('gia_tri_giam')
            ->limit(8)
            ->get();
    }
}
