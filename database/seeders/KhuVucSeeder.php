<?php

namespace Database\Seeders;

use App\Models\ChiNhanh;
use App\Models\KhuVuc;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class KhuVucSeeder extends Seeder
{
    public function run(): void
    {
        $tenKhuVucs = [
            'Hải Châu',
            'Thanh Khê',
            'Sơn Trà',
            'Ngũ Hành Sơn',
            'Cẩm Lệ',
            'Liên Chiểu',
        ];

        $khuVucs = collect($tenKhuVucs)->mapWithKeys(function ($ten) {
            $khuVuc = KhuVuc::updateOrCreate(
                ['slug' => Str::slug($ten)],
                [
                    'ten_khu_vuc' => $ten,
                    'mo_ta' => 'Khu vực rạp tại ' . $ten . ', Đà Nẵng',
                    'trang_thai' => true,
                ]
            );

            return [$ten => $khuVuc];
        });

        ChiNhanh::all()->each(function (ChiNhanh $chiNhanh) use ($khuVucs) {
            $khuVuc = $khuVucs->first(function (KhuVuc $item) use ($chiNhanh) {
                return str_contains($chiNhanh->dia_chi ?? '', $item->ten_khu_vuc)
                    || str_contains($chiNhanh->ten_chi_nhanh ?? '', $item->ten_khu_vuc);
            });

            $chiNhanh->update(['khu_vuc_id' => $khuVuc?->id ?? $khuVucs->first()?->id]);
        });
    }
}
