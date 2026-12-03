<?php

namespace App\Services;

use App\Models\SuatChieu;
use Carbon\Carbon;

class SuatChieuKhaDungService
{
    public const SO_PHUT_KHOA_ONLINE_TRUOC_GIO_CHIEU = 30;
    private const TIMEZONE_RAP = 'Asia/Ho_Chi_Minh';

    public function thoiGianBatDau(SuatChieu $suatChieu): Carbon
    {
        return Carbon::parse(
            Carbon::parse($suatChieu->ngay_chieu, self::TIMEZONE_RAP)->format('Y-m-d') . ' ' . $suatChieu->gio_bat_dau,
            self::TIMEZONE_RAP
        );
    }

    public function daBatDau(SuatChieu $suatChieu): bool
    {
        return $this->bayGioTaiRap()->gte($this->thoiGianBatDau($suatChieu));
    }

    public function dangKhoaOnlineTrongBaMuoiPhutCuoi(SuatChieu $suatChieu): bool
    {
        $thoiGianBatDau = $this->thoiGianBatDau($suatChieu);

        return $this->bayGioTaiRap()->lt($thoiGianBatDau)
            && $this->bayGioTaiRap()->gte($thoiGianBatDau->copy()->subMinutes(self::SO_PHUT_KHOA_ONLINE_TRUOC_GIO_CHIEU));
    }

    public function lyDoKhongTheBan(SuatChieu $suatChieu): ?string
    {
        return $this->lyDoKhongTheBanTrucTiep($suatChieu);
    }

    public function lyDoKhongTheBanOnline(SuatChieu $suatChieu): ?string
    {
        if ($lyDo = $this->lyDoKhongTheBanTheoTrangThaiRap($suatChieu)) {
            return $lyDo;
        }

        $thoiGianBatDau = $this->thoiGianBatDau($suatChieu);

        if ($this->bayGioTaiRap()->gte($thoiGianBatDau)) {
            return 'Suất chiếu đã bắt đầu, hệ thống đã khóa bán vé online và bán vé tại quầy.';
        }

        if ($this->bayGioTaiRap()->gte($thoiGianBatDau->copy()->subMinutes(self::SO_PHUT_KHOA_ONLINE_TRUOC_GIO_CHIEU))) {
            return 'Suất chiếu còn dưới 30 phút nữa sẽ bắt đầu. Bán vé online đã đóng, vui lòng mua vé trực tiếp tại quầy.';
        }

        return null;
    }

    public function lyDoKhongTheBanTrucTiep(SuatChieu $suatChieu): ?string
    {
        $suatChieu->loadMissing('phongChieu.chiNhanh');

        if ($lyDo = $this->lyDoKhongTheBanTheoTrangThaiRap($suatChieu)) {
            return $lyDo;
        }

        $thoiGianBatDau = $this->thoiGianBatDau($suatChieu);

        if ($this->bayGioTaiRap()->gte($thoiGianBatDau)) {
            return 'Suất chiếu đã bắt đầu hoặc đã qua, không thể bán vé.';
        }

        return null;
    }

    public function lyDoKhongTheSoat(SuatChieu $suatChieu): ?string
    {
        $suatChieu->loadMissing('phongChieu.chiNhanh');

        if ($suatChieu->phongChieu->chiNhanh->trang_thai !== 'hoat_dong') {
            return 'Chi nhánh đang tạm ngưng, tạm thời không soát vé.';
        }

        if ($suatChieu->phongChieu->trang_thai !== 'hoat_dong') {
            return 'Phòng chiếu đang bảo trì, tạm thời không soát vé.';
        }

        $batDau = $this->thoiGianBatDau($suatChieu);
        $ketThuc = Carbon::parse($batDau->format('Y-m-d') . ' ' . $suatChieu->gio_ket_thuc, self::TIMEZONE_RAP);
        if ($ketThuc->lte($batDau)) {
            $ketThuc->addDay();
        }

        if ($this->bayGioTaiRap()->lt($batDau->copy()->subHour())) {
            return 'Chưa đến giờ soát vé. Vé được vào rạp từ 60 phút trước giờ chiếu.';
        }

        if ($this->bayGioTaiRap()->gt($ketThuc)) {
            return 'Suất chiếu đã kết thúc, vé không còn hiệu lực để vào rạp.';
        }

        return null;
    }

    public function suatChieuBiTrung(
        int $phongChieuId,
        string $ngayChieu,
        string $gioBatDau,
        string $gioKetThuc,
        ?int $boQuaSuatChieuId = null
    ): ?SuatChieu {
        $batDauMoi = Carbon::parse($ngayChieu . ' ' . $gioBatDau, self::TIMEZONE_RAP);
        $ketThucMoiCoDonPhong = Carbon::parse($ngayChieu . ' ' . $gioKetThuc, self::TIMEZONE_RAP);
        if ($ketThucMoiCoDonPhong->lte($batDauMoi)) {
            $ketThucMoiCoDonPhong->addDay();
        }
        $ketThucMoiCoDonPhong->addMinutes(15);

        return SuatChieu::with('phim')
            ->where('phong_chieu_id', $phongChieuId)
            ->whereBetween('ngay_chieu', [$batDauMoi->copy()->subDay()->toDateString(), $ketThucMoiCoDonPhong->toDateString()])
            ->when($boQuaSuatChieuId, fn ($query) => $query->where('id', '!=', $boQuaSuatChieuId))
            ->orderBy('gio_bat_dau')
            ->get()
            ->first(function (SuatChieu $suatChieu) use ($batDauMoi, $ketThucMoiCoDonPhong) {
                $batDauCu = $this->thoiGianBatDau($suatChieu);
                $ketThucCuCoDonPhong = Carbon::parse($batDauCu->toDateString() . ' ' . $suatChieu->gio_ket_thuc, self::TIMEZONE_RAP);
                if ($ketThucCuCoDonPhong->lte($batDauCu)) {
                    $ketThucCuCoDonPhong->addDay();
                }
                $ketThucCuCoDonPhong->addMinutes(15);

                return $batDauMoi->lt($ketThucCuCoDonPhong)
                    && $ketThucMoiCoDonPhong->gt($batDauCu);
            });
    }

    private function lyDoKhongTheBanTheoTrangThaiRap(SuatChieu $suatChieu): ?string
    {
        $suatChieu->loadMissing('phongChieu.chiNhanh');

        if ($suatChieu->phongChieu->chiNhanh->trang_thai !== 'hoat_dong') {
            return 'Chi nhánh đang tạm ngưng, không thể bán vé cho suất chiếu này.';
        }

        if ($suatChieu->phongChieu->trang_thai !== 'hoat_dong') {
            return 'Phòng chiếu đang bảo trì, không thể bán vé cho suất chiếu này.';
        }

        return null;
    }

    private function bayGioTaiRap(): Carbon
    {
        return Carbon::now(self::TIMEZONE_RAP);
    }
}
