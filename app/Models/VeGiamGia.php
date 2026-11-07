<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class VeGiamGia extends Model
{
    public const DOI_TUONG = [
        'tat_ca' => 'Tất cả khách hàng',
        'khach_vang_lai' => 'Khách vãng lai (online, không có tài khoản)',
        'khach_tai_quay' => 'Khách trực tiếp tại quầy (chưa xác định tài khoản)',
        'co_tai_khoan' => 'Khách có tài khoản (online hoặc tại quầy)',
        'hang_thanh_vien' => 'Khách có tài khoản thuộc hạng cụ thể',
    ];

    protected $table = 've_giam_gia';

    protected $fillable = [
        'ma_giam_gia',
        'ten_chuong_trinh',
        'mo_ta',
        'loai_giam',
        'gia_tri_giam',
        'giam_toi_da',
        'don_hang_toi_thieu',
        'so_luong',
        'so_luong_da_dung',
        'bat_dau_luc',
        'ket_thuc_luc',
        'dang_hoat_dong',
        'hang_khach_hang_id',
        'doi_tuong',
    ];

    protected $casts = [
        'gia_tri_giam' => 'integer',
        'giam_toi_da' => 'integer',
        'don_hang_toi_thieu' => 'integer',
        'so_luong' => 'integer',
        'so_luong_da_dung' => 'integer',
        'bat_dau_luc' => 'datetime',
        'ket_thuc_luc' => 'datetime',
        'dang_hoat_dong' => 'boolean',
        'hang_khach_hang_id' => 'integer',
    ];

    public function hangKhachHang()
    {
        return $this->belongsTo(HangKhachHang::class, 'hang_khach_hang_id');
    }

    public function dungDoiTuong(?User $khachHang, string $nguonDat = 'online'): bool
    {
        return match ($this->doi_tuong) {
            'tat_ca' => true,
            'khach_vang_lai' => $khachHang === null && $nguonDat === 'online',
            'khach_tai_quay' => $khachHang === null && $nguonDat === 'truc_tiep',
            'co_tai_khoan' => $khachHang !== null,
            'hang_thanh_vien' => $this->hang_khach_hang_id !== null && $khachHang !== null
                && $khachHang->hangKhachHangHienTai()?->id === $this->hang_khach_hang_id,
            default => false,
        };
    }

    public function tenDoiTuong(): string
    {
        return $this->doi_tuong === 'hang_thanh_vien'
            ? 'Khách có tài khoản — Hạng '.($this->hangKhachHang?->ten_hang ?? 'không còn khả dụng')
            : (self::DOI_TUONG[$this->doi_tuong] ?? 'Đối tượng không hợp lệ');
    }

    public function scopeChoKhachHang(Builder $query, ?User $khachHang, string $nguonDat = 'online'): Builder
    {
        return $query->where(function (Builder $query) use ($khachHang, $nguonDat): void {
            $query->where('doi_tuong', 'tat_ca');
            if ($khachHang) {
                $query->orWhere('doi_tuong', 'co_tai_khoan');
                if ($hangId = $khachHang->hangKhachHangHienTai()?->id) {
                    $query->orWhere(fn (Builder $rank) => $rank->where('doi_tuong', 'hang_thanh_vien')->where('hang_khach_hang_id', $hangId));
                }
            } elseif ($nguonDat === 'online') {
                $query->orWhere('doi_tuong', 'khach_vang_lai');
            } elseif ($nguonDat === 'truc_tiep') {
                $query->orWhere('doi_tuong', 'khach_tai_quay');
            }
        });
    }
}
