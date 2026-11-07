<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'name',
        'email',
        'so_dien_thoai',
        'avatar_path',
        'avatar_position_x',
        'avatar_position_y',
        'avatar_scale',
        'diem_tich_luy',
        'tong_tien_da_chi',
        'cap_bac',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function phimsXemSau()
    {
        return $this->belongsToMany(Phim::class, 'phim_xem_sau')->withTimestamps();
    }

    public function ves()
    {
        return $this->hasMany(Ve::class, 'user_id');
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? Storage::url($this->avatar_path) : null;
    }

    public function avatarObjectPosition(): string
    {
        return (int) ($this->avatar_position_x ?? 50) . '% ' . (int) ($this->avatar_position_y ?? 50) . '%';
    }

    public function avatarScale(): float
    {
        return max(100, (int) ($this->avatar_scale ?? 100)) / 100;
    }

    public function capBacTheoChiTieu(?int $tongTien = null): string
    {
        $tongTien ??= (int) $this->tong_tien_da_chi;
        $hang = HangKhachHang::timTheoChiTieu($tongTien);

        if ($hang) {
            return $hang->ten_hang;
        }

        return match (true) {
            $tongTien >= 5000001 => 'Kim cương',
            $tongTien >= 2000001 => 'Bạch kim',
            $tongTien >= 1000001 => 'Vàng',
            $tongTien >= 500000 => 'Bạc',
            default => 'Đồng',
        };
    }

    public function hangKhachHangHienTai(): ?HangKhachHang
    {
        return HangKhachHang::timTheoChiTieu((int) $this->tong_tien_da_chi);
    }

    public function hangKhachHangTiepTheo(): ?HangKhachHang
    {
        return HangKhachHang::hangTiepTheo((int) $this->tong_tien_da_chi);
    }

    public function congChiTieu(int $soTien): void
    {
        if ($soTien <= 0) {
            return;
        }

        $tongTienMoi = (int) $this->tong_tien_da_chi + $soTien;

        $this->forceFill([
            'diem_tich_luy' => (int) $this->diem_tich_luy + $soTien,
            'tong_tien_da_chi' => $tongTienMoi,
            'cap_bac' => $this->capBacTheoChiTieu($tongTienMoi),
        ])->save();
    }

    public function dongBoChiTieuTuVe(): void
    {
        $tongTien = (int) $this->ves()
            ->where('trang_thai', 'da_thanh_toan')
            ->sum('tong_tien');

        if (
            (int) $this->tong_tien_da_chi === $tongTien
            && (int) $this->diem_tich_luy === $tongTien
            && $this->cap_bac === $this->capBacTheoChiTieu($tongTien)
        ) {
            return;
        }

        $this->forceFill([
            'diem_tich_luy' => $tongTien,
            'tong_tien_da_chi' => $tongTien,
            'cap_bac' => $this->capBacTheoChiTieu($tongTien),
        ])->save();
    }
}
