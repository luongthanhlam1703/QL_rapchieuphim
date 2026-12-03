<?php

namespace App\Services;

use App\Models\HoanTienTaiQuay;
use App\Models\PhanCa;
use App\Models\PhieuHoanTien;
use App\Models\ThanhToanBaoPhong;
use App\Models\Ve;

class ChotCaThuNganService
{
    public const KHOAN = [
        'tien_mat' => 'Thu tiền mặt',
        'chuyen_khoan' => 'Thu chuyển khoản',
        'hoan_tien_mat' => 'Hoàn tiền mặt',
        'hoan_qua_cong' => 'Phiếu hoàn qua cổng đã xử lý',
    ];

    public function soHeThong(PhanCa $ca): array
    {
        $chiNhanh = $ca->chi_nhanh_id;
        $staff = $ca->nhan_vien_id;
        $batDau = $ca->bat_dau_thuc_te;
        $ketThuc = $ca->ket_thuc_thuc_te->min($ca->ketThucDuKien());
        $trongCa = fn ($query, string $cot) => $query->where($cot, '>=', $batDau)->where($cot, '<', $ketThuc);

        $veTaiQuay = $trongCa(Ve::where('nguon_dat', 'truc_tiep')->where('thu_boi_id', $staff)
            ->whereHas('suatChieu.phongChieu', fn ($q) => $q->where('chi_nhanh_id', $chiNhanh)), 'thu_luc')->sum('tong_tien');
        $baoPhong = $trongCa(ThanhToanBaoPhong::where('thu_boi', $staff)
            ->whereHas('datBaoPhong', fn ($q) => $q->where('chi_nhanh_id', $chiNhanh))
            ->whereIn('phuong_thuc', ['tien_mat', 'chuyen_khoan']), 'da_thu_luc')
            ->selectRaw('phuong_thuc, SUM(so_tien) AS tong')->groupBy('phuong_thuc')->pluck('tong', 'phuong_thuc');
        $hoanTaiQuay = $trongCa(HoanTienTaiQuay::where('chi_nhanh_id', $chiNhanh)->where('nhan_vien_id', $staff)
            ->where('phuong_thuc', 'tien_mat'), 'created_at')->sum('so_tien');
        $phieuHoan = $trongCa(PhieuHoanTien::where('chi_nhanh_id', $chiNhanh)->where('nhan_vien_xu_ly_id', $staff)
            ->where('trang_thai', 'da_hoan'), 'hoan_tat_luc')
            ->selectRaw('phuong_thuc, SUM(so_tien_hoan) AS tong')->groupBy('phuong_thuc')->pluck('tong', 'phuong_thuc');

        return [
            'tien_mat' => (int) $veTaiQuay + (int) $baoPhong->get('tien_mat'),
            'chuyen_khoan' => (int) $baoPhong->get('chuyen_khoan'),
            'hoan_tien_mat' => (int) $hoanTaiQuay + (int) $phieuHoan->get('tien_mat'),
            'hoan_qua_cong' => (int) $phieuHoan->get('cong_thanh_toan'),
        ];
    }
}
