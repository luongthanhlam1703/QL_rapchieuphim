<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PhanCa extends Model
{
    protected $table = 'phan_ca';

    protected $fillable = [
        'chi_nhanh_id',
        'nhan_vien_id',
        'ngay_lam',
        'gio_bat_dau',
        'gio_ket_thuc',
        'trang_thai',
        'ghi_chu',
        'bat_dau_thuc_te',
        'ket_thuc_thuc_te',
    ];

    protected $casts = [
        'ngay_lam' => 'date',
        'bat_dau_thuc_te' => 'datetime',
        'ket_thuc_thuc_te' => 'datetime',
    ];

    public function chiNhanh()
    {
        return $this->belongsTo(ChiNhanh::class, 'chi_nhanh_id');
    }

    public function batDauDuKien(): Carbon
    {
        return $this->ngay_lam->copy()->setTimeFromTimeString($this->gio_bat_dau);
    }

    public function ketThucDuKien(): Carbon
    {
        return $this->ngay_lam->copy()->setTimeFromTimeString($this->gio_ket_thuc);
    }

    public function trongKhungGio(): bool
    {
        return $this->trang_thai === 'di_lam' && now()->gte($this->batDauDuKien()) && now()->lt($this->ketThucDuKien());
    }

    public function tinhTrang(): string
    {
        if ($this->trang_thai !== 'di_lam') {
            return $this->trang_thai === 'co_phep' ? 'Nghỉ có phép' : 'Nghỉ';
        }
        if ($this->ket_thuc_thuc_te) {
            return 'Đã kết thúc';
        }
        if ($this->bat_dau_thuc_te) {
            return now()->gte($this->ketThucDuKien()) ? 'Chưa kết thúc ca' : 'Đang làm việc';
        }

        return now()->lt($this->batDauDuKien()) ? 'Sắp đến ca' : (now()->gte($this->ketThucDuKien()) ? 'Không ghi nhận vào ca' : 'Chưa bắt đầu');
    }

    public function anhChupLich(): array
    {
        return ['ngay_lam' => $this->ngay_lam->toDateString(), 'gio_bat_dau' => substr($this->gio_bat_dau, 0, 5), 'gio_ket_thuc' => substr($this->gio_ket_thuc, 0, 5), 'nhan_vien_id' => (int) $this->nhan_vien_id, 'trang_thai' => $this->trang_thai];
    }

    public function nhanVien()
    {
        return $this->belongsTo(NhanVien::class, 'nhan_vien_id');
    }

    public function chotThuNgan()
    {
        return $this->hasOne(ChotCaThuNgan::class, 'phan_ca_id');
    }
}
