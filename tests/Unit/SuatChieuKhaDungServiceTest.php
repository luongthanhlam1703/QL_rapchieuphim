<?php

namespace Tests\Unit;

use App\Models\ChiNhanh;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Services\SuatChieuKhaDungService;
use Carbon\Carbon;
use Tests\TestCase;

class SuatChieuKhaDungServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_kiem_tra_khung_gio_soat_ve(): void
    {
        $suatChieu = new SuatChieu([
            'ngay_chieu' => '2026-09-27',
            'gio_bat_dau' => '15:00:00',
            'gio_ket_thuc' => '17:00:00',
        ]);
        $chiNhanh = new ChiNhanh(['trang_thai' => 'hoat_dong']);
        $phong = new PhongChieu(['trang_thai' => 'hoat_dong']);
        $phong->setRelation('chiNhanh', $chiNhanh);
        $suatChieu->setRelation('phongChieu', $phong);
        $service = new SuatChieuKhaDungService();

        Carbon::setTestNow(Carbon::parse('2026-09-27 13:59:00', 'Asia/Ho_Chi_Minh'));
        $this->assertStringContainsString('Chưa đến giờ', $service->lyDoKhongTheSoat($suatChieu));

        Carbon::setTestNow(Carbon::parse('2026-09-27 14:30:00', 'Asia/Ho_Chi_Minh'));
        $this->assertNull($service->lyDoKhongTheSoat($suatChieu));

        Carbon::setTestNow(Carbon::parse('2026-09-27 17:01:00', 'Asia/Ho_Chi_Minh'));
        $this->assertStringContainsString('đã kết thúc', $service->lyDoKhongTheSoat($suatChieu));
    }

    public function test_suat_qua_nua_dem_duoc_soat_den_gio_ket_thuc(): void
    {
        $suatChieu = new SuatChieu([
            'ngay_chieu' => '2026-09-27',
            'gio_bat_dau' => '23:30:00',
            'gio_ket_thuc' => '01:30:00',
        ]);
        $chiNhanh = new ChiNhanh(['trang_thai' => 'hoat_dong']);
        $phong = new PhongChieu(['trang_thai' => 'hoat_dong']);
        $phong->setRelation('chiNhanh', $chiNhanh);
        $suatChieu->setRelation('phongChieu', $phong);
        $service = new SuatChieuKhaDungService();

        Carbon::setTestNow(Carbon::parse('2026-09-28 00:30:00', 'Asia/Ho_Chi_Minh'));
        $this->assertNull($service->lyDoKhongTheSoat($suatChieu));
    }
}
