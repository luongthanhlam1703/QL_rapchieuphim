<?php

namespace App\Services;

use App\Models\{HoanTienTaiQuay, HoanTienVe, NhanVien, User, Ve, VeCombo};
use App\Notifications\StaffNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HoanTienTaiQuayService
{
    public function lyDoKhongTheHoan(Ve $ticket): ?string
    {
        if ($ticket->nguon_dat !== 'truc_tiep') return 'Vé online không hoàn tại luồng tiền mặt này.';
        if ($ticket->hoanTien) return 'Vé đã được hoàn tiền.';
        if ($ticket->trang_thai !== 'da_thanh_toan' || ! $ticket->thu_luc) return 'Vé chưa có thanh toán tại quầy hợp lệ.';
        if ($ticket->da_soat_ve || $ticket->soat_luc) return 'Vé đã vào rạp, không được hoàn.';
        if (app(SuatChieuKhaDungService::class)->daBatDau($ticket->suatChieu)) return 'Suất chiếu đã bắt đầu, không được hoàn.';
        if ($ticket->veCombos->contains(fn ($combo) => $combo->da_giao)) return 'Combo gắn vé đã giao; không hoàn tại luồng này.';
        return null;
    }

    public function hoan(Ve $root, array $ids, string $reason): HoanTienTaiQuay
    {
        return DB::transaction(function () use ($root, $ids, $reason) {
            $actor = auth('staff')->user();
            abort_unless(in_array($actor->vai_tro, ['thu_ngan', 'admin'], true), 403);
            $current = Ve::findOrFail($root->id);
            $tickets = Ve::where('nguon_dat', $current->nguon_dat)
                ->when($current->ma_dat_ve, fn ($q) => $q->where('ma_dat_ve', $current->ma_dat_ve), fn ($q) => $q->whereKey($current->id))
                ->orderBy('id')->lockForUpdate()->get();
            foreach ($tickets as $ticket) {
                $branch = $ticket->suatChieu->phongChieu->chi_nhanh_id;
                abort_if($actor->vai_tro !== 'admin' && (int) $actor->chi_nhanh_id !== (int) $branch, 403);
            }
            $selected = $tickets->whereIn('id', $ids);
            if ($selected->isEmpty() || $selected->count() !== count(array_unique($ids))) {
                throw ValidationException::withMessages(['ve_ids' => 'Vé chọn không thuộc đơn này.']);
            }
            // Delivery and gate admission lock the same ticket before changing their state.
            VeCombo::whereIn('ve_id', $ids)->orderBy('id')->lockForUpdate()->get();
            $selected->load('veCombos', 'hoanTien');
            foreach ($selected as $ticket) {
                if ($reasonBlocked = $this->lyDoKhongTheHoan($ticket)) {
                    throw ValidationException::withMessages(['ve_ids' => $ticket->ma_ve.': '.$reasonBlocked]);
                }
            }
            $total = (int) $selected->sum('tong_tien');
            $receipt = HoanTienTaiQuay::create([
                'ma_phieu' => 'HTQ-'.Str::upper(Str::random(12)), 'chi_nhanh_id' => $current->suatChieu->phongChieu->chi_nhanh_id,
                'nhan_vien_id' => $actor->id, 'ten_nhan_vien' => $actor->ho_ten,
                'ma_don' => $current->ma_dat_ve ?: $current->ma_ve, 'so_tien' => $total, 'ly_do' => $reason,
                'phuong_thuc' => 'tien_mat',
            ]);
            foreach ($selected as $ticket) {
                HoanTienVe::create(['hoan_tien_tai_quay_id' => $receipt->id, 've_id' => $ticket->id, 'ma_ve' => $ticket->ma_ve, 'so_tien' => (int) $ticket->tong_tien]);
                $ticket->update(['trang_thai' => 'da_huy', 'huy_luc' => now(), 'huy_boi' => $actor->ho_ten,
                    'ly_do_huy' => 'Hoàn tại quầy '.$receipt->ma_phieu.': '.$reason, 'bill_trang_thai_thanh_toan' => 'Đã hoàn tiền tại quầy']);
            }
            foreach ($selected->whereNotNull('user_id')->groupBy('user_id')->sortKeys() as $userId => $userTickets) {
                $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();
                $amount = (int) $userTickets->sum('tong_tien');
                $spent = max(0, (int) $user->tong_tien_da_chi - $amount);
                $user->forceFill(['tong_tien_da_chi' => $spent, 'diem_tich_luy' => max(0, (int) $user->diem_tich_luy - $amount), 'cap_bac' => $user->capBacTheoChiTieu($spent)])->save();
            }
            app(NhatKyThaoTacService::class)->ghi('thu_ngan.hoan_tien', $receipt->chi_nhanh_id,
                'Hoàn '.$total.' đ · '.$receipt->ma_don.' · '.$receipt->ma_phieu,
                ['doi_tuong' => $receipt, 'sau' => ['ve_ids' => $ids, 'so_tien' => $total, 'ly_do' => $reason]]);
            if ($selected->contains(fn ($ticket) => $ticket->veCombos->isNotEmpty())) {
                foreach (NhanVien::where('chi_nhanh_id', $receipt->chi_nhanh_id)->where('vai_tro', 'nhan_vien_dich_vu')->where('trang_thai', 'dang_lam')->get() as $staff) {
                    $remainingCombo = VeCombo::whereHas('ve', fn ($q) => $q->whereIn('id', $tickets->pluck('id'))->where('trang_thai', 'da_thanh_toan'))->exists();
                    if (! $remainingCombo) {
                        $staff->unreadNotifications()->where('data->loai', 'combo_can_chuan_bi')->where('data->ma_dat_ve', $receipt->ma_don)->update(['read_at' => now()]);
                    }
                    $staff->notify(new StaffNotification(['loai' => 'combo_da_hoan_tien', 'tieu_de' => 'Đơn có vé đã hoàn · '.$receipt->ma_don,
                        'noi_dung' => 'Không giao combo gắn các vé đã hoàn: '.$selected->pluck('ma_ve')->join(', ').'. Kiểm tra lại đơn trước khi giao.',
                        'nguoi_gui' => $actor->ho_ten]));
                }
            }
            return $receipt;
        }, 3);
    }
}
