<?php

namespace App\Services;

use App\Models\ThanhToanOnline;
use App\Models\ThanhToanBaoPhong;
use Carbon\Carbon;

class PaymentGatewayService
{
    public function taoUrlThanhToan(ThanhToanOnline $donThanhToan): string
    {
        return $donThanhToan->cong_thanh_toan === 'vnpay'
            ? $this->taoUrlVnpay($donThanhToan)
            : route('datve.payment.test', $donThanhToan);
    }

    public function xacThucVnpay(array $duLieu): bool
    {
        $hashSecret = config('services.vnpay.hash_secret');
        $secureHash = $duLieu['vnp_SecureHash'] ?? null;

        if (! $hashSecret || ! $secureHash) {
            return false;
        }

        return is_string($secureHash) && hash_equals(
            hash_hmac('sha512', $this->taoChuoiKyVnpay($duLieu), $hashSecret), $secureHash
        );
    }

    public function vnpayBaoPhongSanSang(): bool
    {
        return (bool) (config('services.vnpay.enabled') && config('services.vnpay.tmn_code')
            && config('services.vnpay.hash_secret') && config('services.vnpay.url'));
    }

    public function urlVnpayBaoPhong(ThanhToanBaoPhong $lenh): string
    {
        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => config('services.vnpay.tmn_code'),
            'vnp_Amount' => $lenh->so_tien * 100,
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $lenh->ma_online,
            'vnp_OrderInfo' => 'Thanh toan bao phong '.$lenh->datBaoPhong->ma_don,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => route('baophong.payment.return'),
            'vnp_IpAddr' => request()->ip() ?: '127.0.0.1',
            'vnp_CreateDate' => now('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_ExpireDate' => $lenh->online_het_han->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
        ];
        $params['vnp_SecureHash'] = hash_hmac('sha512', $this->taoChuoiKyVnpay($params), config('services.vnpay.hash_secret'));

        return config('services.vnpay.url').'?'.http_build_query($params);
    }

    private function taoUrlVnpay(ThanhToanOnline $donThanhToan): string
    {
        if (! config('services.vnpay.enabled')) {
            return route('datve.payment.test', $donThanhToan);
        }

        if (! config('services.vnpay.tmn_code') || ! config('services.vnpay.hash_secret')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'payment_method' => 'Cổng thanh toán hiện chưa sẵn sàng. Vui lòng thử lại sau hoặc liên hệ hỗ trợ.',
            ]);
        }

        $thoiGianVnpay = Carbon::now('Asia/Ho_Chi_Minh');
        $soPhutHetHan = max(1, (int) config('services.vnpay.expire_minutes', 15));
        $maThamChieu = (int) preg_replace('/\D/', '', $donThanhToan->ma_don) . $thoiGianVnpay->format('His');

        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => config('services.vnpay.tmn_code'),
            'vnp_Amount' => (int) $donThanhToan->tong_tien * 100,
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $maThamChieu,
            'vnp_OrderInfo' => 'Thanh toan don ve ' . $donThanhToan->ma_don,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => route('datve.payment.return', ['gateway' => 'vnpay']),
            'vnp_IpAddr' => request()->ip() ?: '127.0.0.1',
            'vnp_CreateDate' => $thoiGianVnpay->format('YmdHis'),
            'vnp_ExpireDate' => $thoiGianVnpay->copy()->addMinutes($soPhutHetHan)->format('YmdHis'),
        ];

        $params['vnp_SecureHash'] = hash_hmac('sha512', $this->taoChuoiKyVnpay($params), config('services.vnpay.hash_secret'));
        $donThanhToan->update(['du_lieu_gui' => $params]);

        return config('services.vnpay.url') . '?' . http_build_query($params);
    }

    private function taoChuoiKyVnpay(array $params): string
    {
        unset($params['vnp_SecureHash'], $params['vnp_SecureHashType']);
        ksort($params);

        $hashParts = [];
        foreach ($params as $key => $value) {
            if (! is_scalar($value) || $value === '' || ! str_starts_with($key, 'vnp_')) {
                continue;
            }

            $hashParts[] = urlencode($key) . '=' . urlencode((string) $value);
        }

        return implode('&', $hashParts);
    }
}
