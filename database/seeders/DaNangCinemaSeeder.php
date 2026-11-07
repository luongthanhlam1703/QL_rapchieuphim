<?php

namespace Database\Seeders;

use App\Models\ChiNhanh;
use App\Models\Ghe;
use App\Models\KhuVuc;
use App\Models\PhongChieu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DaNangCinemaSeeder extends Seeder
{
    // Areas follow the application's existing district filters. Addresses use
    // street/landmark names to avoid mixing old districts with new wards.
    public const CINEMAS = [
        ['Rạp Chiếu phim Lê Độ', '46 Trần Phú, Hải Châu 1, Hải Châu, Đà Nẵng', 'Hải Châu', ['Rạp Lê Độ', 'Rạp Đà Nẵng - Hải Châu']],
        ['CGV Vincom Đà Nẵng', 'Tầng 4, Vincom Plaza, 910A Ngô Quyền, Đà Nẵng', 'Sơn Trà', 'Rạp Đà Nẵng - Sơn Trà'],
        ['Metiz Cinema', 'Tầng 1, Helio Center, 01 đường 2/9, Hòa Cường Nam, Hải Châu, Đà Nẵng', 'Hải Châu', 'CineViet Hải Châu'],
        ['Starlight Đà Nẵng', 'Tầng 4, Tòa nhà Nguyễn Kim, 46 Điện Biên Phủ, Đà Nẵng', 'Thanh Khê', 'CineViet Thanh Khê'],
        ['CGV Vĩnh Trung Plaza', 'Tầng 4, Vĩnh Trung Plaza, 255-257 Hùng Vương, Đà Nẵng', 'Thanh Khê', 'CineViet Sơn Trà'],
        ['Lotte Cinema Đà Nẵng', 'Tầng 5-6, Lotte Mart Đà Nẵng, 06 Nại Nam, Hòa Cường Bắc, Hải Châu, Đà Nẵng', 'Hải Châu', 'CineViet Cẩm Lệ'],
        ['Galaxy Cinema Coop Đà Nẵng', 'Tầng 3, Co.opmart, 478 Điện Biên Phủ, Đà Nẵng', 'Thanh Khê', 'CineViet Liên Chiểu'],
        ['Galaxy CineX AEON Mall Thanh Khê', 'TTTM AEON Mall Thanh Khê, 46 Điện Biên Phủ, Đà Nẵng', 'Thanh Khê', 'CineViet Ngũ Hành Sơn'],
        ['RIO Hoà Khánh Đà Nẵng', '403 Tôn Đức Thắng, phường Hòa Khánh, Đà Nẵng', 'Liên Chiểu', null],
        ['CGV MM Supercenter Đà Nẵng', 'Tầng 3, TTTM MM Supercenter, 167 Nguyễn Sinh Sắc, Đà Nẵng', 'Liên Chiểu', null],
        ['Zone7 Mini Cinema', '27 Đào Tấn, Hải Châu, Đà Nẵng (rạp mini/phòng chiếu riêng tư)', 'Hải Châu', null],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::CINEMAS as [$name, $address, $areaName, $legacyName]) {
                $area = KhuVuc::firstOrCreate(['slug' => Str::slug($areaName)], [
                    'ten_khu_vuc' => $areaName,
                    'trang_thai' => true,
                ]);
                // Rename known demo records in place: retain room, staff and
                // ticket foreign keys. Never repurpose an unrelated branch.
                $branch = ChiNhanh::where('ten_chi_nhanh', $name)->first()
                    ?? ($legacyName ? ChiNhanh::whereIn('ten_chi_nhanh', (array) $legacyName)->first() : null)
                    ?? new ChiNhanh;
                $branch->fill([
                    'ten_chi_nhanh' => $name,
                    'dia_chi' => $address,
                    'khu_vuc_id' => $area->id,
                    'so_dien_thoai' => null,
                    'trang_thai' => 'hoat_dong',
                ])->save();

                // Only supply demo rooms for a new/empty branch. Existing seat
                // maps and room capacity are managed by the application.
                if ($branch->phongChieus()->exists()) {
                    continue;
                }
                foreach (range(1, 3) as $number) {
                    $room = PhongChieu::create([
                        'chi_nhanh_id' => $branch->id,
                        'ten_phong' => 'Phòng ' . $number,
                        'suc_chua' => 30,
                        'trang_thai' => 'hoat_dong',
                        'ghi_chu' => 'Phòng và sơ đồ ghế mô phỏng cho dự án; không phải dữ liệu phòng thực tế.',
                    ]);
                    foreach (range('A', 'E') as $row) {
                        foreach (range(1, 6) as $seat) {
                            Ghe::create([
                                'phong_chieu_id' => $room->id,
                                'ky_hieu_ghe' => $row . $seat,
                                'loai_ghe' => $row === 'E' ? 'vip' : 'thuong',
                                'gia_them' => $row === 'E' ? 20000 : 0,
                            ]);
                        }
                    }
                }
            }
        });
        $this->command?->info('Đã cập nhật ' . count(self::CINEMAS) . ' rạp thật tại Đà Nẵng.');
    }
}
