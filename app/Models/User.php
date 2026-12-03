<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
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

    public function bankLink(): HasOne
    {
        return $this->hasOne(BankLink::class);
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
        $chiTieu = DB::transaction(function () {
            $user = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $tongTien = $user->tinhChiTieuRong();
            $duLieu = [
                'diem_tich_luy' => $tongTien,
                'tong_tien_da_chi' => $tongTien,
                'cap_bac' => $user->capBacTheoChiTieu($tongTien),
            ];
            $user->forceFill($duLieu);
            if ($user->isDirty()) {
                $user->save();
            }

            return $duLieu;
        }, 3);

        $this->forceFill($chiTieu)->syncOriginalAttributes(array_keys($chiTieu));
    }

    private function tinhChiTieuRong(): int
    {
        $donDaTra = ThanhToanOnline::where('user_id', $this->id)
            ->whereIn('trang_thai', ['da_thanh_toan', 'thanh_cong'])
            ->get(['tong_tien', 've_ids']);
        $veTrongDon = $donDaTra->flatMap(fn (ThanhToanOnline $don) => $don->ve_ids ?? [])->unique()->all();

        $veDaTra = $this->ves()->where(function ($query) {
            $query->where('trang_thai', 'da_thanh_toan')->orWhere(function ($query) {
                $query->where('trang_thai', 'da_huy')->where(function ($query) {
                    $query->whereNotNull('bill_ngay_giao_dich')->orWhereNotNull('thu_luc')
                        ->orWhereHas('phieuHoanTien')->orWhereHas('phieuHoanTienNhom')->orWhereHas('hoanTien');
                });
            });
        })->get(['id', 'nguon_dat', 'ma_dat_ve', 'tong_tien', 'bill_tong_tien']);

        $taiQuay = $veDaTra->where('nguon_dat', 'truc_tiep')->sum('tong_tien');
        $onlineCu = $veDaTra->where('nguon_dat', 'online')->whereNotIn('id', $veTrongDon)
            ->groupBy(fn (Ve $ve) => $ve->ma_dat_ve ?: '#'.$ve->id)
            ->sum(fn ($ves) => $ves->max('bill_tong_tien') ?? $ves->sum('tong_tien'));

        $daHoan = PhieuHoanTien::where('user_id', $this->id)
            ->where('trang_thai', 'da_hoan')->sum('so_tien_hoan');
        $daHoanTaiQuay = HoanTienVe::whereIn('ve_id', $this->ves()->select('id'))->sum('so_tien');

        return max(0, (int) ($donDaTra->sum('tong_tien') + $onlineCu + $taiQuay - $daHoan - $daHoanTaiQuay));
    }
}
