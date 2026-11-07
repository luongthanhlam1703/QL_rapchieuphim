<?php

namespace App\Services;

use App\Models\Phim;
use App\Models\User;
use App\Models\Ve;
use Carbon\Carbon;

class DanhGiaPhimService
{
    private const TIMEZONE_RAP = 'Asia/Ho_Chi_Minh';

    public function duocDanhGia(User $user, Phim $phim): bool
    {
        return Ve::query()
            ->where('user_id', $user->id)
            ->where('trang_thai', 'da_thanh_toan')
            ->whereHas('suatChieu', fn ($query) => $query->where('phim_id', $phim->id))
            ->with('suatChieu')
            ->get()
            ->contains(fn (Ve $ve) => $this->suatChieuDaKetThuc($ve));
    }

    private function suatChieuDaKetThuc(Ve $ve): bool
    {
        if (! $ve->suatChieu) {
            return false;
        }

        $thoiGianKetThuc = Carbon::parse(
            Carbon::parse($ve->suatChieu->ngay_chieu, self::TIMEZONE_RAP)->format('Y-m-d') . ' ' . $ve->suatChieu->gio_ket_thuc,
            self::TIMEZONE_RAP
        );
        $thoiGianBatDau = app(SuatChieuKhaDungService::class)->thoiGianBatDau($ve->suatChieu);
        if ($thoiGianKetThuc->lte($thoiGianBatDau)) {
            $thoiGianKetThuc->addDay();
        }

        return Carbon::now(self::TIMEZONE_RAP)->gte($thoiGianKetThuc);
    }
}
