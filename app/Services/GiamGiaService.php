<?php

namespace App\Services;

use App\Models\User;
use App\Models\Ve;
use App\Models\VeGiamGia;

class GiamGiaService
{
    public function tinhGiamGiaVoucher(string $maGiamGia, int $tongTienGoc, ?User $khachHang = null, string $nguonDat = 'online'): array
    {
        $maGiamGia = strtoupper(trim($maGiamGia));

        if ($maGiamGia === '') {
            return $this->ketQuaVoucher($maGiamGia);
        }

        $ma = VeGiamGia::where('ma_giam_gia', $maGiamGia)->first();

        if (! $ma || ! $ma->dang_hoat_dong) {
            return $this->ketQuaVoucher($maGiamGia, null, 0, 'Mã giảm giá không tồn tại hoặc đã tắt.');
        }

        if (! $ma->dungDoiTuong($khachHang, $nguonDat)) {
            return $this->ketQuaVoucher($maGiamGia, $ma, 0, 'Mã giảm giá chỉ áp dụng cho: '.$ma->tenDoiTuong().'.');
        }

        if ($ma->bat_dau_luc && now()->lt($ma->bat_dau_luc)) {
            return $this->ketQuaVoucher($maGiamGia, $ma, 0, 'Mã giảm giá chưa đến thời gian áp dụng.');
        }

        if ($ma->ket_thuc_luc && now()->gt($ma->ket_thuc_luc)) {
            return $this->ketQuaVoucher($maGiamGia, $ma, 0, 'Mã giảm giá đã hết hạn.');
        }

        if ($ma->so_luong !== null && $ma->so_luong_da_dung >= $ma->so_luong) {
            return $this->ketQuaVoucher($maGiamGia, $ma, 0, 'Mã giảm giá đã hết số lượng.');
        }

        if ($tongTienGoc < $ma->don_hang_toi_thieu) {
            return $this->ketQuaVoucher(
                $maGiamGia,
                $ma,
                0,
                'Đơn hàng chưa đạt tối thiểu ' . number_format($ma->don_hang_toi_thieu, 0, ',', '.') . ' đ.'
            );
        }

        $tienGiam = $ma->loai_giam === 'phan_tram'
            ? (int) floor($tongTienGoc * $ma->gia_tri_giam / 100)
            : (int) $ma->gia_tri_giam;

        if ($ma->loai_giam === 'phan_tram' && $ma->giam_toi_da !== null) {
            $tienGiam = min($tienGiam, (int) $ma->giam_toi_da);
        }

        return $this->ketQuaVoucher($maGiamGia, $ma, min($tienGiam, $tongTienGoc));
    }

    public function tinhGiamGiaDauThang(?User $khachHang, int $tongTienGoc): array
    {
        $thongTin = $khachHang ? $this->thongTinUuDaiDauThang($khachHang) : [
            'ten_hang' => null,
            'phan_tram' => 0,
            'toi_da' => null,
            'du_dieu_kien' => false,
        ];

        $ketQua = array_merge([
            'ap_dung' => false,
            'tien_giam' => 0,
        ], $thongTin);

        if (! $ketQua['du_dieu_kien'] || $tongTienGoc <= 0) {
            return $ketQua;
        }

        $tienGiam = (int) floor($tongTienGoc * $ketQua['phan_tram'] / 100);

        if ($ketQua['toi_da'] !== null) {
            $tienGiam = min($tienGiam, (int) $ketQua['toi_da']);
        }

        $ketQua['ap_dung'] = $tienGiam > 0;
        $ketQua['tien_giam'] = min($tienGiam, $tongTienGoc);

        return $ketQua;
    }

    public function thongTinUuDaiDauThang(User $user): array
    {
        $hang = $user->hangKhachHangHienTai();
        $phanTram = (int) ($hang?->giam_gia_dau_thang_phan_tram ?? 0);
        $daCoDonTrongThang = Ve::where('user_id', $user->id)
            ->where('trang_thai', 'da_thanh_toan')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->exists();

        return [
            'ten_hang' => $hang?->ten_hang,
            'phan_tram' => $phanTram,
            'toi_da' => $hang?->giam_gia_dau_thang_toi_da !== null ? (int) $hang->giam_gia_dau_thang_toi_da : null,
            'du_dieu_kien' => (bool) ($hang && $phanTram > 0 && ! $daCoDonTrongThang),
            'da_dung_trong_thang' => $daCoDonTrongThang,
        ];
    }

    public function tinhTongGiamGia(?User $khachHang, string $maGiamGia, int $tongTienGoc, string $nguonDat = 'online'): array
    {
        $voucher = $this->tinhGiamGiaVoucher($maGiamGia, $tongTienGoc, $khachHang, $nguonDat);
        $dauThang = $this->tinhGiamGiaDauThang($khachHang, $tongTienGoc);
        $tongGiam = min($tongTienGoc, $voucher['tien_giam'] + $dauThang['tien_giam']);

        return [
            'ma' => $voucher['ma'],
            'chuong_trinh' => $voucher['chuong_trinh'],
            'loi' => $voucher['loi'],
            'voucher' => $voucher,
            'dau_thang' => $dauThang,
            'tien_giam' => $tongGiam,
        ];
    }

    private function ketQuaVoucher(string $ma, ?VeGiamGia $chuongTrinh = null, int $tienGiam = 0, ?string $loi = null): array
    {
        return [
            'ma' => $ma,
            'chuong_trinh' => $chuongTrinh,
            'tien_giam' => $tienGiam,
            'loi' => $loi,
        ];
    }
}
