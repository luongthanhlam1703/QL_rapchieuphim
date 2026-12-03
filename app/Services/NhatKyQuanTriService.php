<?php

namespace App\Services;

use App\Models\NhatKyQuanTri;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class NhatKyQuanTriService
{
    private const COT = [
        'nhan_vien' => ['vai_tro', 'chi_nhanh_id', 'trang_thai'],
        'chi_nhanh' => ['ten_chi_nhanh', 'khu_vuc_id', 'dia_chi', 'trang_thai'],
        'phong_chieu' => ['chi_nhanh_id', 'ten_phong', 'suc_chua', 'trang_thai', 'so_do_ghe'],
        'suat_chieu' => ['phim_id', 'phong_chieu_id', 'ngay_chieu', 'gio_bat_dau', 'gio_ket_thuc', 'gia_ve_goc', 'gia_ve_doi', 'dinh_dang', 'ngon_ngu_hien_thi'],
        've' => ['ma_ve', 'ma_dat_ve', 'trang_thai', 'ly_do_huy'],
    ];

    public function ghi(Model $muc, string $thaoTac, ?array $truoc, ?array $sau): void
    {
        if (! request()->routeIs('admin.*') || auth('staff')->user()?->vai_tro !== 'admin') {
            return;
        }
        $cot = self::COT[$muc->getTable()];
        $truoc = $truoc === null ? null : Arr::only($truoc, $cot);
        $sau = $sau === null ? null : Arr::only($sau, $cot);
        if ($truoc == $sau) {
            return;
        }
        $staff = auth('staff')->user();
        NhatKyQuanTri::create([
            'nhan_vien_id' => $staff->id, 'nguoi_thuc_hien' => $staff->ho_ten,
            'doi_tuong' => $muc->getTable(), 'doi_tuong_id' => $muc->id, 'thao_tac' => $thaoTac,
            'truoc' => $truoc, 'sau' => $sau,
        ]);
    }
}
