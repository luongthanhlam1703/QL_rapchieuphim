<?php

namespace App\Services;

use App\Models\ThanhToanOnline;
use App\Models\Ve;
use App\Notifications\VeNotification;
use Illuminate\Support\Facades\DB;

class GiuGheService
{
    public const SO_PHUT_GIU_GHE = 5;

    public function huyVeQuaHan(?int $userId = null): int
    {
        $veQuaHan = Ve::with('user')
            ->where('trang_thai', 'cho_thanh_toan')
            ->where('nguon_dat', 'online')
            ->whereNotNull('giu_den')
            ->where('giu_den', '<=', now())
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->get();

        if ($veQuaHan->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($veQuaHan): void {
            $veIds = $veQuaHan->pluck('id')->values();

            Ve::whereIn('id', $veIds)->update([
                'trang_thai' => 'da_huy',
            ]);

            ThanhToanOnline::where('trang_thai', 'cho_thanh_toan')
                ->get()
                ->filter(fn ($don) => collect($don->ve_ids ?? [])->intersect($veIds)->isNotEmpty())
                ->each(function (ThanhToanOnline $don): void {
                    $don->update([
                        'trang_thai' => 'qua_han',
                        'du_lieu_nhan' => [
                            ...($don->du_lieu_nhan ?? []),
                            'loi_noi_bo' => 'payment_hold_expired',
                            'het_han_luc' => now()->toDateTimeString(),
                        ],
                    ]);
                });

            $veQuaHan->groupBy('user_id')->each(function ($ves): void {
                $veDauTien = $ves->first();

                if (! $veDauTien?->user) {
                    return;
                }

                $veDauTien->user->notify(new VeNotification(
                    'Đơn đặt vé đã quá hạn',
                    'Đơn vé chưa thanh toán trong ' . self::SO_PHUT_GIU_GHE . ' phút nên đã được hủy, ghế đã được mở lại.',
                    $veDauTien,
                    'huy_giu_ghe'
                ));
            });
        });

        return $veQuaHan->count();
    }
}
