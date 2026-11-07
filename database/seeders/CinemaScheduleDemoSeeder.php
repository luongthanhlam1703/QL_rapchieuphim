<?php

namespace Database\Seeders;

use App\Models\ChiNhanh;
use App\Models\Ghe;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CinemaScheduleDemoSeeder extends Seeder
{
    public function run(): void
    {
        $phims = Phim::orderBy('id')->take(8)->get();

        if ($phims->isEmpty()) {
            return;
        }

        ChiNhanh::with('khuVuc')
            ->where('trang_thai', 'hoat_dong')
            ->get()
            ->each(function (ChiNhanh $chiNhanh, int $chiNhanhIndex) use ($phims) {
                $phongChieus = collect(['Phong 1', 'Phong 2', 'Phong 3'])->map(function ($tenPhong, int $phongIndex) use ($chiNhanh) {
                    $phong = PhongChieu::updateOrCreate(
                        [
                            'chi_nhanh_id' => $chiNhanh->id,
                            'ten_phong' => $tenPhong,
                        ],
                        [
                            'suc_chua' => 30,
                            'trang_thai' => 'hoat_dong',
                            'ghi_chu' => $phongIndex === 0 ? 'Phong tieu chuan' : 'Phong man hinh lon',
                        ]
                    );

                    $this->taoGheChoPhong($phong);

                    return $phong;
                });

                $khungGioTheoPhong = [
                    ['10:30', '12:45', '15:00', '17:15', '19:00', '21:25'],
                    ['11:10', '13:45', '16:00', '18:15', '20:30', '22:45'],
                    ['14:20', '19:30', '21:20'],
                ];

                foreach (range(0, 5) as $ngayCong) {
                    $ngayChieu = Carbon::today()->addDays($ngayCong)->toDateString();

                    foreach ($phongChieus as $phongIndex => $phong) {
                        $phim = $phims[($chiNhanhIndex + $ngayCong + $phongIndex) % $phims->count()];
                        $thoiLuong = max((int) $phim->thoi_luong, 100);
                        $giaVe = [60000, 85000, 170000][$phongIndex] ?? 85000;

                        foreach ($khungGioTheoPhong[$phongIndex] as $gioBatDau) {
                            $gioKetThuc = Carbon::parse($ngayChieu . ' ' . $gioBatDau)
                                ->addMinutes($thoiLuong + 15)
                                ->format('H:i');

                            SuatChieu::updateOrCreate(
                                [
                                    'phim_id' => $phim->id,
                                    'phong_chieu_id' => $phong->id,
                                    'ngay_chieu' => $ngayChieu,
                                    'gio_bat_dau' => $gioBatDau,
                                ],
                                [
                                    'gio_ket_thuc' => $gioKetThuc,
                                    'gia_ve_goc' => $giaVe,
                                    'dinh_dang' => $phongIndex === 1 ? 'IMAX' : '2D',
                                    'ngon_ngu_hien_thi' => $phongIndex === 2 ? 'Long tieng Viet' : 'Phu de Viet',
                                    'ghi_chu' => $ngayCong === 0 ? 'Suat trong ngay' : null,
                                ]
                            );
                        }
                    }
                }
            });
    }

    private function taoGheChoPhong(PhongChieu $phong): void
    {
        foreach (['A', 'B', 'C', 'D', 'E'] as $hang) {
            for ($so = 1; $so <= 6; $so++) {
                $loai = $hang === 'E' ? 'vip' : 'thuong';

                Ghe::firstOrCreate(
                    [
                        'phong_chieu_id' => $phong->id,
                        'ky_hieu_ghe' => $hang . $so,
                    ],
                    [
                        'loai_ghe' => $loai,
                        'gia_them' => $loai === 'vip' ? 20000 : 0,
                    ]
                );
            }
        }
    }
}
