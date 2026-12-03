<?php

namespace App\Http\Controllers;

use App\Models\DatBaoPhong;
use App\Models\DoiSoatBaoPhong;
use App\Models\PhongChieu;
use App\Models\ThanhToanBaoPhong;
use App\Services\DatBaoPhongService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BaoPhongPaymentController extends Controller
{
    public function batDau(Request $request, DatBaoPhong $datBaoPhong, DatBaoPhongService $service, PaymentGatewayService $gateway)
    {
        app(DatBaoPhongController::class)->kiemTraKhach($request, $datBaoPhong);
        $service->kiemTra($gateway->vnpayBaoPhongSanSang(), 'VNPAY chưa sẵn sàng. Bạn có thể thanh toán tại quầy.');
        $lenh = DB::transaction(function () use ($datBaoPhong, $service) {
            $don = DatBaoPhong::whereKey($datBaoPhong->id)->lockForUpdate()->firstOrFail();
            $service->kiemTra($service->duocThu($don), 'Đơn chưa đủ điều kiện thanh toán hoặc đã hết hạn.');
            $lenh = $don->thanhToans()->whereNull('da_thu_luc')->firstOrFail();
            $han = $don->da_thu === 0 ? $don->han_thanh_toan : $don->bat_dau;
            $service->kiemTra($han->gt(now()->addMinute()), 'Đã quá sát hạn thanh toán online. Vui lòng liên hệ rạp.');
            $service->kiemTra(! $lenh->can_doi_soat_luc && (! $lenh->ma_online || $lenh->online_het_han->isFuture()),
                'Lệnh online đang chờ đối soát. Vui lòng liên hệ rạp trước khi thanh toán lại.');
            if (! $lenh->ma_online) {
                $lenh->update([
                    'ma_online' => 'BPR'.Str::upper(Str::random(26)),
                    'online_het_han' => now()->addMinutes(max(1, (int) config('services.vnpay.expire_minutes', 15)))->min($han),
                ]);
            }

            return $lenh;
        }, 3);

        if (! $datBaoPhong->user_id) {
            $request->session()->put('bao_phong_vnpay', $datBaoPhong->ma_don);
        }

        return redirect()->away($gateway->urlVnpayBaoPhong($lenh));
    }

    public function ketQua(Request $request, PaymentGatewayService $gateway)
    {
        $data = $request->query();
        abort_unless($gateway->xacThucVnpay($data), 403);
        $lenh = ThanhToanBaoPhong::where('ma_online', (string) ($data['vnp_TxnRef'] ?? ''))->firstOrFail();
        $don = $lenh->datBaoPhong;
        if ($don->user_id || $request->session()->get('bao_phong_vnpay') === $don->ma_don) {
            return redirect($don->urlKhach())->with('thongbao', 'Kết quả chính thức cập nhật khi rạp nhận xác nhận từ VNPAY.');
        }

        // The signed guest link is delivered only to the request browser and contact email.
        return response()->view('bao_phong.ket_qua', ['daThu' => (bool) $lenh->da_thu_luc]);
    }

    public function ipn(array $data, PaymentGatewayService $gateway, DatBaoPhongService $service)
    {
        $traLoi = fn (string $code, string $message) => response()->json(['RspCode' => $code, 'Message' => $message]);
        if (! $gateway->vnpayBaoPhongSanSang() || ! $gateway->xacThucVnpay($data)
            || ($data['vnp_TmnCode'] ?? null) !== config('services.vnpay.tmn_code')) {
            return $traLoi('97', 'Invalid signature');
        }
        $lenh = ThanhToanBaoPhong::where('ma_online', (string) $data['vnp_TxnRef'])->first();
        if (! $lenh) {
            return $this->ipnDaDoiSoat($data, $traLoi);
        }
        if (! is_scalar($data['vnp_Amount'] ?? null) || (string) $data['vnp_Amount'] !== (string) ($lenh->so_tien * 100)) {
            return $traLoi('04', 'Invalid amount');
        }
        $phongId = $lenh->datBaoPhong->phong_chieu_id;

        return DB::transaction(function () use ($lenh, $phongId, $data, $service, $traLoi) {
            PhongChieu::whereKey($phongId)->lockForUpdate()->firstOrFail();
            $don = DatBaoPhong::whereKey($lenh->dat_bao_phong_id)->lockForUpdate()->firstOrFail();
            $lenh = ThanhToanBaoPhong::whereKey($lenh->id)->firstOrFail();
            if ($lenh->ma_online !== $data['vnp_TxnRef']) {
                return $this->ipnDaDoiSoat($data, $traLoi);
            }
            if ($lenh->da_thu_luc || $lenh->can_doi_soat_luc) {
                return $traLoi('02', 'Order already confirmed');
            }
            $ketQua = (string) ($data['vnp_ResponseCode'] ?? '');
            $trangThai = (string) ($data['vnp_TransactionStatus'] ?? '');
            if ($ketQua === '07' || in_array($trangThai, ['04', '05', '06', '07', '09'], true)) {
                $lenh->update(['can_doi_soat_luc' => now()]);

                return $traLoi('00', 'Payment requires reconciliation');
            }
            if ($trangThai === '01') {
                return $traLoi('99', 'Payment is still pending');
            }
            if ($ketQua !== '00' || $trangThai !== '00') {
                $lenh->update(['ma_online' => null, 'online_het_han' => null]);

                return $traLoi('00', 'Payment failed');
            }
            $ma = $data['vnp_TransactionNo'] ?? null;
            if (! is_string($ma) || ! preg_match('/^[0-9]{1,30}$/D', $ma)) {
                return $traLoi('99', 'Invalid transaction number');
            }
            if (! $service->duocThu($don)) {
                $lenh->update(['phuong_thuc' => 'vnpay', 'ma_giao_dich' => $ma, 'can_doi_soat_luc' => now()]);

                return $traLoi('00', 'Payment recorded for reconciliation');
            }
            $service->ghiNhanThu($don, $lenh, 'vnpay', $ma);

            return $traLoi('00', 'Confirm Success');
        }, 3);
    }

    private function ipnDaDoiSoat(array $data, callable $traLoi)
    {
        $doiSoat = DoiSoatBaoPhong::where('ma_online', $data['vnp_TxnRef'])->first();
        if (! $doiSoat) {
            return $traLoi('01', 'Order not found');
        }
        $soTien = ThanhToanBaoPhong::whereKey($doiSoat->thanh_toan_bao_phong_id)->value('so_tien');
        if (! is_scalar($data['vnp_Amount'] ?? null) || (string) $data['vnp_Amount'] !== (string) ($soTien * 100)) {
            return $traLoi('04', 'Invalid amount');
        }
        $maGiaoDich = $data['vnp_TransactionNo'] ?? null;
        if ($doiSoat->ket_qua === 'khong_thu' && ($data['vnp_ResponseCode'] ?? null) === '00'
            && ($data['vnp_TransactionStatus'] ?? null) === '00' && is_string($maGiaoDich)
            && preg_match('/^[0-9]{1,30}$/D', $maGiaoDich)) {
            DoiSoatBaoPhong::whereKey($doiSoat->id)->whereNull('phat_sinh_luc')
                ->update(['phat_sinh_luc' => now(), 'ma_giao_dich_phat_sinh' => $maGiaoDich]);
        }

        return $traLoi('02', 'Already reconciled');
    }
}
