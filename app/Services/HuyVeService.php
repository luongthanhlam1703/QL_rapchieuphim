<?php

namespace App\Services;

use App\Models\PhieuHoanTien;
use App\Models\ThanhToanOnline;
use App\Models\User;
use App\Models\Ve;
use App\Models\VeCombo;
use App\Models\VeGiamGia;
use App\Notifications\VeNotification;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class HuyVeService
{
    public const SO_GIAY_CHO_HUY = 60;

    public const LY_DO = [
        'doi_lich' => 'Thay đổi kế hoạch',
        'dat_nham' => 'Đặt nhầm phim, suất chiếu hoặc ghế',
        'dat_trung' => 'Đặt vé trùng',
        'su_co' => 'Gặp sự cố khi đặt vé',
    ];

    public function lyDoKhongTheYeuCau(Ve $ve): ?string
    {
        return $this->lyDoKhongTheTraNhom($ve, $this->vesCungDon($ve, $this->donCuaVe($ve)));
    }

    public function veConHieuLucCungDon(Ve $ve): ?Ve
    {
        return $this->vesCungDon($ve, $this->donCuaVe($ve))->firstWhere('trang_thai', 'da_thanh_toan');
    }

    private function lyDoKhongTheTraNhom(Ve $ve, Collection $ves): ?string
    {
        if ($ve->nguon_dat !== 'online' || $ve->trang_thai !== 'da_thanh_toan') {
            return 'Chỉ có thể yêu cầu trả vé online đã thanh toán.';
        }
        if ($ves->contains(fn (Ve $item) => $item->da_soat_ve)) {
            return 'Vé đã được sử dụng, không thể hủy.';
        }
        if ($ves->contains(fn (Ve $item) => $item->huy_cho_xac_nhan_den !== null)) {
            return 'Vé đang có yêu cầu chờ hủy.';
        }
        if ($ves->isEmpty() || $ves->contains(fn (Ve $item) => ! in_array($item->trang_thai, ['da_thanh_toan', 'da_huy'], true))) {
            return 'Đơn có vé chưa hoàn tất thanh toán, không thể trả toàn bộ.';
        }
        if (! $ve->suatChieu || now()->addHours(2)->gt(app(SuatChieuKhaDungService::class)->thoiGianBatDau($ve->suatChieu))) {
            return 'Chỉ có thể yêu cầu trả vé trước giờ chiếu ít nhất 2 tiếng.';
        }

        return null;
    }

    public function yeuCauHuy(Ve $ve, User $user, ?string $lyDo = null, ?string $anh = null): CarbonInterface
    {
        abort_unless($ve->user_id === $user->id, 403);

        $don = $this->donCuaVe($ve);

        return DB::transaction(function () use ($ve, $don, $user, $lyDo, $anh) {
            [$ves] = $this->khoaDon($ve, $don);
            $ve = $ves->find($ve->id) ?? throw ValidationException::withMessages(['loi' => 'Không xác định được các ghế thuộc đơn.']);
            abort_unless($ve->user_id === $user->id, 403);
            if ($loi = $this->lyDoKhongTheTraNhom($ve, $ves)) {
                throw ValidationException::withMessages(['loi' => $loi]);
            }
            $den = now()->addSeconds(self::SO_GIAY_CHO_HUY);
            $dangThanhToan = $ves->where('trang_thai', 'da_thanh_toan');
            Ve::whereKey($dangThanhToan->modelKeys())->update(['huy_cho_xac_nhan_den' => $den]);
            $ve->update(['huy_du_lieu_cho' => ['ly_do' => $lyDo, 'anh' => $anh, 'theo_don' => true]]);

            return $den;
        }, 3);
    }

    public function giuVe(Ve $ve): bool
    {
        $don = $this->donCuaVe($ve);

        return DB::transaction(function () use ($ve, $don) {
            [$ves] = $this->khoaDon($ve, $don);
            $ve = $ves->find($ve->id);
            if (! $ve) {
                return false;
            }
            if ($ve->trang_thai !== 'da_thanh_toan' || ! $ve->huy_cho_xac_nhan_den?->isFuture()) {
                return false;
            }
            $this->boYeuCauDangCho($ves);

            return true;
        }, 3);
    }

    public function xacNhanHuyNgay(Ve $ve): bool
    {
        return $this->hoanTatHuy($ve, 'khach_tu_huy');
    }

    public function chotHuyHetHan(?int $userId = null, ?int $veId = null): int
    {
        $soVe = 0;
        $ves = Ve::where('trang_thai', 'da_thanh_toan')->where('huy_cho_xac_nhan_den', '<=', now())
            ->when($userId !== null, fn ($query) => $query->where('user_id', $userId))
            ->when($veId !== null, fn ($query) => $query->whereKey($veId))
            ->lazyById(100);
        foreach ($ves as $ve) {
            try {
                $soVe += (int) $this->hoanTatHuy($ve, 'khach_tu_huy', chiKhiHetHan: true);
            } catch (Throwable $loi) {
                report($loi);
            }
        }

        return $soVe;
    }

    public function hoanTatHuy(Ve $ve, string $nguonHuy, ?string $lyDo = null, bool $chiKhiHetHan = false): bool
    {
        $don = $this->donCuaVe($ve);

        return DB::transaction(function () use ($ve, $don, $nguonHuy, $lyDo, $chiKhiHetHan) {
            [$ves, $don] = $this->khoaDon($ve, $don);
            $ve = $ves->find($ve->id);
            if (! $ve || $ve->trang_thai !== 'da_thanh_toan') {
                return false;
            }
            if ($nguonHuy === 'khach_tu_huy' && (! $ve->huy_cho_xac_nhan_den
                || ($chiKhiHetHan && $ve->huy_cho_xac_nhan_den->isFuture()))) {
                return false;
            }
            if ($ves->contains(fn (Ve $item) => $item->da_soat_ve || ! in_array($item->trang_thai, ['da_thanh_toan', 'da_huy'], true))) {
                $this->boYeuCauDangCho($ves);

                return false;
            }

            $canHuy = $ves->where('trang_thai', 'da_thanh_toan');
            $veGuiYeuCau = $ves->first(fn (Ve $item) => $item->huy_du_lieu_cho !== null);
            if ($nguonHuy === 'khach_tu_huy' && $canHuy->count() > 1 && ! ($veGuiYeuCau?->huy_du_lieu_cho['theo_don'] ?? false)) {
                $this->boYeuCauDangCho($ves);

                return false;
            }
            $khach = $ve->user_id ? User::lockForUpdate()->find($ve->user_id) : null;
            $huyLuc = now();
            $lyDo ??= $veGuiYeuCau?->huy_du_lieu_cho['ly_do'] ?? 'Khách hàng yêu cầu trả vé.';
            Ve::whereKey($canHuy->modelKeys())
                ->update([
                    'trang_thai' => 'da_huy', 'huy_luc' => $huyLuc, 'ly_do_huy' => $lyDo,
                    'huy_boi' => $nguonHuy === 'admin_huy' ? auth('staff')->user()->ho_ten : 'Khách hàng',
                    'huy_cho_xac_nhan_den' => null, 'huy_du_lieu_cho' => null,
                ]);

            $daGhiNhan = PhieuHoanTien::whereIn('ve_id', $ves->modelKeys())->where('trang_thai', '!=', 'tu_choi')
                ->lockForUpdate()->get()->sum('so_tien_hoan');
            $thucThu = $don?->tong_tien ?? ($ve->nguon_dat === 'online' ? $ve->bill_tong_tien : null) ?? $ves->sum('tong_tien');
            $tienVe = max(0, (int) $thucThu - (int) $daGhiNhan);
            $khongHoan = (int) VeCombo::whereIn('ve_id', $ves->modelKeys())->where('da_giao', true)
                ->selectRaw('COALESCE(SUM(so_luong * don_gia), 0) as tong')->value('tong');
            $tienHoan = max(0, $tienVe - $khongHoan);
            $phieu = $ve->phieuHoanTien()->create([
                'chi_nhanh_id' => $ve->suatChieu->phongChieu->chi_nhanh_id, 'user_id' => $ve->user_id,
                'ma_don' => $don?->ma_don ?: $ve->ma_dat_ve, 'nguon_dat' => $ve->nguon_dat,
                'phuong_thuc' => $ve->nguon_dat === 'online' ? 'cong_thanh_toan' : 'tien_mat',
                'so_tien_ve' => $tienVe, 'so_tien_khong_hoan' => $khongHoan, 'so_tien_hoan' => $tienHoan,
                'nguon_huy' => $nguonHuy, 'ly_do' => $lyDo, 'anh_minh_chung' => $veGuiYeuCau?->huy_du_lieu_cho['anh'] ?? null,
            ]);
            if ($canHuy->count() > 1) {
                Ve::whereKey($canHuy->modelKeys())->update(['phieu_hoan_tien_nhom_id' => $phieu->id]);
            }
            $this->hoanLuotMa($don);
            $khach?->notify(new VeNotification('Đã hủy vé',
                'Vé '.($don?->ma_don ?: $ve->ma_dat_ve ?: $ve->ma_ve).' đã hủy '.$canHuy->count().' ghế. Số tiền hoàn dự kiến: '.number_format($tienHoan, 0, ',', '.').' đ. Thu ngân sẽ xử lý phiếu hoàn tiền.',
                $ve, 'huy_ve'));

            return true;
        }, 3);
    }

    private function donCuaVe(Ve $ve): ?ThanhToanOnline
    {
        return $ve->nguon_dat === 'online'
            ? ThanhToanOnline::where('user_id', $ve->user_id)->whereJsonContains('ve_ids', $ve->id)
                ->whereIn('trang_thai', ['da_thanh_toan', 'thanh_cong'])->latest('id')->first()
            : null;
    }

    private function vesCungDon(Ve $ve, ?ThanhToanOnline $don, bool $khoa = false): Collection
    {
        $query = Ve::where('user_id', $ve->user_id)->where('nguon_dat', $ve->nguon_dat)
            ->where('suat_chieu_id', $ve->suat_chieu_id)->orderBy('id');
        if ($don) {
            $ids = array_unique($don->ve_ids ?? []);
            $query->whereKey($ids);
        } elseif ($ve->nguon_dat === 'online' && $ve->ma_dat_ve && $ve->user_id) {
            $query->where('ma_dat_ve', $ve->ma_dat_ve);
        } else {
            $query->whereKey($ve->id);
        }
        $ves = $query->when($khoa, fn ($query) => $query->lockForUpdate())->get();

        return $don && $ves->count() !== count($ids) ? new Collection : $ves;
    }

    private function khoaDon(Ve $ve, ?ThanhToanOnline $don): array
    {
        // Cùng thứ tự khóa với luồng xác nhận thanh toán online.
        $don = $don ? ThanhToanOnline::lockForUpdate()->findOrFail($don->id) : null;

        return [$this->vesCungDon($ve, $don, khoa: true), $don];
    }

    private function boYeuCauDangCho(Collection $ves): void
    {
        $ves->each(fn (Ve $item) => $this->xoaAnhChoSauCommit($item));
        Ve::whereKey($ves->modelKeys())->update(['huy_cho_xac_nhan_den' => null, 'huy_du_lieu_cho' => null]);
    }

    public function xoaAnhChoSauCommit(Ve $ve): void
    {
        if ($anh = $ve->huy_du_lieu_cho['anh'] ?? null) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($anh));
        }
    }

    private function hoanLuotMa(?ThanhToanOnline $don): void
    {
        if (! $don?->ma_giam_gia || ($don->du_lieu_nhan['da_hoan_luot_ma'] ?? false)) {
            return;
        }

        $ids = array_unique($don->ve_ids ?? []);
        if (! $ids || Ve::whereIn('id', $ids)->where('trang_thai', 'da_huy')->count() !== count($ids)) {
            return;
        }

        VeGiamGia::where('ma_giam_gia', $don->ma_giam_gia)->where('so_luong_da_dung', '>', 0)->decrement('so_luong_da_dung');
        $don->update(['du_lieu_nhan' => [...($don->du_lieu_nhan ?? []), 'da_hoan_luot_ma' => true]]);
    }
}
